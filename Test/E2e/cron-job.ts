import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

/** A class name of a cron job: a PHP class name, nothing a shell or PHP string could read otherwise. */
const CLASS_NAME = /^[A-Z][A-Za-z0-9]*(\\[A-Z][A-Za-z0-9]*)+$/;

/**
 * The command that runs PHP in the shop's installation: `E2E_MAGENTO_PHP` when the run sets it (`ddev exec php`,
 * `docker compose exec -T php php`), `ddev exec php` for an installation with a DDEV project, `php` otherwise.
 */
function phpCommand(magentoRoot: string): string[] {
    const configured = process.env['E2E_MAGENTO_PHP']?.trim();

    if (configured !== undefined && configured !== '') {
        return configured.split(/\s+/);
    }

    return fs.existsSync(path.join(magentoRoot, '.ddev')) ? ['ddev', 'exec', 'php'] : ['php'];
}

/**
 * Runs one cron job of the shop by itself, in the cron area, the way the scheduler would call it, and nothing else:
 * no other job and no other group. A test that waits for a job's work runs that job instead of the whole scheduler.
 */
export async function runCronJobAlone(magentoRoot: string, jobClass: string): Promise<void> {
    if (!CLASS_NAME.test(jobClass)) {
        throw new Error(`Not a cron job's class name: ${jobClass}`);
    }

    const [command, ...prefix] = phpCommand(magentoRoot);

    if (command === undefined) {
        throw new Error('No command runs PHP for this installation.');
    }

    // The script reaches PHP on its standard input, so no shell of a wrapper command reads it.
    const script = [
        '<?php',
        'require "app/bootstrap.php";',
        '$bootstrap = \\Magento\\Framework\\App\\Bootstrap::create(BP, $_SERVER);',
        '$objects = $bootstrap->getObjectManager();',
        '$objects->get(\\Magento\\Framework\\App\\State::class)->setAreaCode("crontab");',
        `$objects->get(${JSON.stringify(jobClass)})->execute();`,
    ].join('\n');

    await new Promise<void>((resolve, reject) => {
        const php = spawn(command, prefix, { cwd: magentoRoot, timeout: 120_000 });
        let errors = '';

        php.stderr.on('data', (chunk: Buffer) => {
            errors += chunk.toString();
        });
        php.on('error', reject);
        php.on('close', status => {
            if (status === 0) {
                resolve();
            } else {
                reject(new Error(`The job ${jobClass} ended with ${String(status)}: ${errors.trim()}`));
            }
        });
        php.stdin.end(script);
    });
}
