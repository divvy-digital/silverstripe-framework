# CLAUDE.md

This is Divvy's fork of the SilverStripe 3 framework, `divvy-digital/silverstripe-framework`.
Generate (`divvy-digital/generate`) installs it with Composer into its gitignored `framework/`
folder: generate's `composer.json` requires `silverstripe/framework: "dev-main as 3.x-dev"`, so
Composer tracks this fork's `main` branch (the `as 3.x-dev` alias only satisfies the `^3.7` /
`3.x` constraints from `silverstripe/cms` and friends), and generate's `composer.lock` pins the
exact commit. The `3.7` branch (GitHub's default, so set a pull request's base to `main`) and the
`dev` branch are not tracked: a commit there does not reach a deploy.

To change framework code, commit and push it to `main` of `divvy-digital/silverstripe-framework`,
never in an installed `framework/` copy, then in generate run
`composer update silverstripe/framework` and commit the `composer.lock` bump. An edit to
generate's `framework/` folder has no lasting effect: it is gitignored and `composer install`
overwrites it. The upstream project is long dead, so diverging from it is fine; generate always
serves the framework from `/framework`.
