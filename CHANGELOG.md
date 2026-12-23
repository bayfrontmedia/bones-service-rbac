<!--suppress MarkdownUnresolvedLinkLabel -->
# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

- `[Unreleased]` for upcoming features.
- `Added` for new features.
- `Changed` for changes in existing functionality.
- `Deprecated` for soon-to-be removed features.
- `Removed` for now removed features.
- `Fixed` for any bug fixes.
- `Security` in case of vulnerabilities

## [1.7.2] - 2026.12.22

### Fixed

- Fixed bug introduced in `v1.7.0` where `User::getPermissions()` returned no permissions for users who are not an admin or the owner of the tenant

## [1.7.1] - 2026.12.22

### Fixed

- Fixed bug in the v1.6 database migration where indexes required by, or already removed with, a foreign key could not be
dropped or renamed on MySQL. The migration can be run again on databases where it previously failed.

## [1.7.0] - 2026.12.19

### Added

- Added PHPUnit tests, PHPStan analysis and a GitHub Actions workflow

### Changed

- Updated minimum PHP version to `8.2`, minimum Bones version to `5.3.8` and updated dependencies
- The `rbac.tenant.owner.updated` event is executed after the tenant has been updated instead of before
- `UsersModel::deleteUnverified()` skips users who own a tenant instead of throwing an exception
- Improved performance of `User` and `Tenant` meta methods by caching values which do not exist
- Improved performance of `User::getPermissions()` by not querying permissions for users with no roles
- `HasProtectedPrefix::deleteExpiredTotps()` uses query parameters
- Added array value types to docblocks

### Fixed

- Fixed bug in `TokenAuthenticator` where access tokens could not be authenticated when `user.token.revocable` is `false`
- Fixed bug where an `invitation_duration` or `user.key.max_mins` config value of `0` caused tenant invitations and user keys
to expire immediately instead of never expiring
- Fixed `TypeError` in `User::getMeta()` and `Tenant::getMeta()` when the `meta` field is `null`
- Fixed bug where the protected prefix filter was not reset when an exception was thrown

### Security

- Added validation to ensure related resources belong to the same tenant when creating or updating:
  - `TenantInvitationsModel`: `tenant` and `role`
  - `TenantRolePermissionsModel`: `role` and `tenant_permission`
  - `TenantUserRolesModel`: `tenant_user` and `role`
  - `TenantUserTeamsModel`: `tenant_user` and `team`
- The `tenant` field of `TenantRolesModel`, `TenantTeamsModel`, `TenantUsersModel` and `TenantPermissionsModel`
cannot be changed once created
- `User` roles, teams and permissions only include those which belong to the tenant, ignoring any existing
cross-tenant relationships
- Protected prefix checks are case-insensitive, the same as the database comparison
- `RbacService::hashMatches()` uses a timing-safe comparison
- `PasswordAuthenticator` hashes the password when the user does not exist, so the response time does not reveal
which users exist

## [1.6.0] - 2026.11.22

### Changed

- Updated database indexes

## [1.5.2] - 2026.11.01

### Added

- Added `deleteTokenById` method in `UserTokensModel` class to delete a single token by its ID

### Fixed

- Fixed bugs in `TokenAuthenticator` class related to exceptions being thrown when multiple tokens are found for a user

## [1.5.1] - 2026.10.20

### Changed

- Added original exception message to caught exceptions in `TokenAuthenticator` class

## [1.5.0] - 2026.07.17

### Added

- Added a database migration to perform miscellaneous optimizations

### Changed

- Updated `inEnabledTenant` method in `User` class to not perform another query with `tenantIsEnabled` when the tenant
array is already known

### Fixed

- Fixed bug in `user_tokens` table schema where the `ip` column should be nullable

## [1.4.0] - 2026.01.08

### Added

- Added the following events:
  - `rbac.tenant.role.created`
  - `rbac.tenant.role.updated`
  - `rbac.tenant.role.deleting`
  - `rbac.tenant.role.deleted`
  - `rbac.tenant.team.created`
  - `rbac.tenant.team.updated`
  - `rbac.tenant.team.deleting`
  - `rbac.tenant.team.deleted`
  - `rbac.tenant.user.deleting`

## [1.3.3] - 2025.12.09

### Changed

- Updated dependencies
- Updated Symfony console depreciated `add` function to `addCommand`

## [1.3.2] - 2025.11.06

### Added

- Added `deleteAccessTokens` and `deleteRefreshTokens` methods in the `UserTokens` model

### Changed

- Updated model meta to not dot arrays
- Updated `User` class to only allow admin users to inherit tenant permissions instead of all known global permissions
- Updated dependencies
- Updated `TenantsModel`, `UsersModel` and `UserTokensModel` to not use depreciated `getNullableJsonField` method

## [1.3.1] - 2025.06.18

### Added

- Added meta key validation for resources using `HasNullableJsonField` trait

## [1.3.0] - 2025.06.06

### Added

- Added `UserTokensModel` and related database migration
- Added ability for user to authenticate with multiple access and refresh tokens,
 allowing more than one simultaneous session per user
- Added `$new_users_only` parameter to `deleteUnverified` method
- Added `UserIdAuthenticator`
- Added the `rbac.tenant.owner.updated` event

### Changed

- Removed token-specific methods from `UserMetaModel` to `UserTokensModel`
- Updated documentation

### Removed

- Removed `SoftDeletes` trait from the following resource models:
  - `TenantsModel`
  - `UsersModel`
- Removed `admin.all_permissions` config key in favor of admins inheriting all existing permissions with the option
  of impersonating users.

## [1.2.0] - 2025.05.30

### Added

- Added `admin.all_permissions` config setting to define which tenant permissions are assigned to an admin user

## [1.1.3] - 2025.05.27

### Fixed

- Bugfix when checking user and tenant meta validation rules on create and update
- Bugfix in the query used in `deleteExpiredTotps` and `deleteExpiredTokens` methods

## [1.1.2] - 2025.05.20

### Fixed

- Bugfix in the query used in `deleteExpiredTotps` and `deleteExpiredTokens` methods

## [1.1.1] - 2025.05.03

### Fixed

- Bugfix in `deleteExpiredTotps` and `deleteExpiredTokens` methods 

## [1.1.0] - 2025.03.07

### Changed

- Updated dependencies
- Updated `User` class so admin users inherit all existing permissions for every tenant
- Updated documentation

### Removed

- Removed `SoftDeletes` trait from the following resource models:
  - `PermissionsModel`
  - `TenantInvitationsModel`
  - `TenantMetaModel`
  - `TenantRolesModel`
  - `TenantTeamsModel`
  - `TenantUserMetaModel`
  - `UserKeysModel`
  - `UserMetaModel`

## [1.0.0] - 2025.01.09

### Added

- Initial release