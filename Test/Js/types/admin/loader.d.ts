/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * The admin's module loader and form validator, only as far as the configuration page's field logic uses them.
 */

/** Declares a module of the admin's module loader: its dependencies, and the factory called with them in order */
declare function define(dependencies: readonly string[], factory: (...modules: never[]) => unknown): void;

/** The form validator of the admin's jQuery */
interface AdminFieldValidator {
    /** Adds a check by name; a field takes it by carrying the name as a class */
    addMethod(name: string, check: (value: unknown) => boolean, message: string): void;
}

/** The admin's jQuery, as the field logic reaches it */
interface AdminJQuery {
    readonly validator: AdminFieldValidator;
}
