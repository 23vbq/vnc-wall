# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Docker Compose development environment for the Symfony app (PHP 8.4, Apache)
- Symfony 7.4 application skeleton in `app/`
- Changelog
- PHP-CS-Fixer, PHPStan (level 6, Symfony extension) and PHPUnit with a kernel smoke test ([#2](https://github.com/23vbq/vnc-wall/pull/2))
- CI workflow running PHP-CS-Fixer, PHPStan and PHPUnit, with a coverage summary on pull requests ([#2](https://github.com/23vbq/vnc-wall/pull/2))
- Dependabot for Composer security updates and GitHub Actions version updates ([#2](https://github.com/23vbq/vnc-wall/pull/2))
- PostgreSQL 18 database service in Docker Compose ([#4](https://github.com/23vbq/vnc-wall/pull/4))
- Doctrine ORM with Doctrine Migrations ([#4](https://github.com/23vbq/vnc-wall/pull/4))
- PHPStan Doctrine extension ([#4](https://github.com/23vbq/vnc-wall/pull/4))
- User entity with username, email, roles, account status and creation date ([#5](https://github.com/23vbq/vnc-wall/pull/5))
- `app:user:create` console command for creating users ([#5](https://github.com/23vbq/vnc-wall/pull/5))
- AssetMapper and Tailwind CSS, rebuilt on change in the dev container and built and minified in the production image ([#5](https://github.com/23vbq/vnc-wall/pull/5))
- Login page with username and password, protected by CSRF ([#5](https://github.com/23vbq/vnc-wall/pull/5))
- Whole application requires signing in, except the login page ([#5](https://github.com/23vbq/vnc-wall/pull/5))
- Disabled accounts cannot sign in and are signed out on their next request; the error does not reveal the account status ([#5](https://github.com/23vbq/vnc-wall/pull/5))
- Dashboard page with sign out, which requires a POST request with a CSRF token ([#5](https://github.com/23vbq/vnc-wall/pull/5))
- Login throttling: 5 failed attempts per username and IP address per minute ([#5](https://github.com/23vbq/vnc-wall/pull/5))
- `ROLE_USER` role, granted to new users by default; administrators are created with `app:user:create --role=ROLE_ADMIN` ([#6](https://github.com/23vbq/vnc-wall/pull/6))
- Database test setup with Foundry and DAMA Doctrine Test Bundle; the test database is built from migrations, and CI runs PHPUnit against PostgreSQL 18 ([#6](https://github.com/23vbq/vnc-wall/pull/6))
- Application layout with a sidebar menu, an account menu and toast notifications ([#8](https://github.com/23vbq/vnc-wall/pull/8))
- `ROLE_IDENTITY_MANAGER` role for managing users, included in `ROLE_ADMIN`; only administrators can change administrator accounts or grant `ROLE_ADMIN` ([#8](https://github.com/23vbq/vnc-wall/pull/8))
- Users page with a paginated list and account details ([#8](https://github.com/23vbq/vnc-wall/pull/8))
- Creating and editing users; the password of a new account is generated and shown once ([#8](https://github.com/23vbq/vnc-wall/pull/8))
- Resetting a password to a generated one, enabling and disabling accounts, and permanently deleting them after typing the username; resetting, disabling and deleting are not available on your own account ([#8](https://github.com/23vbq/vnc-wall/pull/8))
- Changing your own password from the account menu; other sessions of the account are signed out ([#10](https://github.com/23vbq/vnc-wall/pull/10))
- Password change throttling: 5 attempts per user per minute ([#10](https://github.com/23vbq/vnc-wall/pull/10))

### Changed

- Minimum PHP version raised to 8.4 ([#2](https://github.com/23vbq/vnc-wall/pull/2))
- Every account has `ROLE_USER`; only additional roles are chosen and stored ([#8](https://github.com/23vbq/vnc-wall/pull/8))
- Usernames cannot start or end with whitespace ([#8](https://github.com/23vbq/vnc-wall/pull/8))
- Sign out moved from the dashboard to the account menu ([#8](https://github.com/23vbq/vnc-wall/pull/8))
