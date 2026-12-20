# [RBAC service](../README.md) > [Authentication](README.md) > TokenAuthenticator

The `Bayfront\BonesService\Rbac\Authenticators\TokenAuthenticator` is used to authenticate a user using an
access or refresh token.

## authenticate

**Description:**

Authenticate with [access or refresh token](../models/usertokens.md#createtoken).
Revokes tokens on errors as needed.

**Parameters:**

- `$token` (string): Token value
- `$type` (string): Any `TYPE_*` constant

**Returns:**

- [User](../user.md)

**Throws:**

- `Bayfront\BonesService\Rbac\Exceptions\Authentication\InvalidTokenException`
- `Bayfront\BonesService\Rbac\Exceptions\Authentication\TokenDoesNotExistException`
- `Bayfront\BonesService\Rbac\Exceptions\Authentication\UnexpectedAuthenticationException`
- `Bayfront\BonesService\Rbac\Exceptions\Authentication\UserDisabledException`
- `Bayfront\BonesService\Rbac\Exceptions\Authentication\UserDoesNotExistException`
- `Bayfront\BonesService\Rbac\Exceptions\Authentication\UserNotVerifiedException`