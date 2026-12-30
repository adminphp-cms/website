# Two-Factor Authentication

- [Introduction](#introduction)
- [Before You Start](#before-you-start)
- [Turning It On](#turning-it-on)
- [Logging In with a Code](#logging-in-with-a-code)
- [Changing Phones or Turning It Off](#changing-phones-or-turning-it-off)
- [A Lost Phone](#a-lost-phone)
- [Requiring It](#requiring-it)
- [Access Keys of AI Assistants](#access-keys-of-ai-assistants)
- [The Application Key](#the-application-key)
- [In Your Tests](#in-your-tests)

## Introduction

With two-factor authentication, the admin asks for a code from the user's phone after their password: a stolen password is no longer enough to get in. Each user turns it on for their own account, and a site can [require it](#requiring-it).

The codes come from an application such as 1Password, Google Authenticator, or Microsoft Authenticator. Nothing is sent by text message.

## Before You Start

Two-factor authentication arrived in AdminPHP 0.4, with four new columns in the users table. On a site installed before, publish and run the migration:

```bash
php artisan adminphp:install --migrate
```

Until it has run, everybody logs in with their password only. See the [Upgrade Guide](/docs/upgrade).

## Turning It On

On the "My account" page, in the "Two-factor authentication" card:

1. click "Turn on" and confirm your password;
2. scan the QR code with your application, or add an account with the key shown below it;
3. enter the code the application shows;
4. keep the 8 recovery codes in a safe place, not on that phone.

> [!WARNING]
> The recovery codes are shown only once. "New recovery codes" makes 8 others, and the former ones stop working.

Turning it on logs the user out of their other browsers. The user can also revoke their [access keys](/docs/mcp) at that moment.

## Logging In with a Code

After the password, the admin asks for the 6-digit code of the application, or for one of the recovery codes. The same step follows a [password reset](/docs/users#login-and-forgotten-passwords), and the dialog that asks for the password again when a session expires.

- Each code works only once, recovery codes included.
- The code must follow the password within 10 minutes.
- After five wrong codes, the user waits up to 5 minutes, whatever the browser.
- "Stay logged in" saves typing a code again on the same browser.

An email tells the user when two-factor authentication is turned on, moved to another phone, turned off, or reset, and when a recovery code is used.

## Changing Phones or Turning It Off

In the same card, "Change phone" moves the codes to another phone. It asks for the password and a code from the former phone, or a recovery code. The former phone works until the change is complete; the user then receives 8 new recovery codes.

"Turn off" brings back the login with a password only. It is not offered when the site requires two-factor authentication.

## A Lost Phone

A user who lost their phone logs in with a recovery code, then uses "Change phone".

Without the recovery codes either, an administrator opens the user from the ["Users" page](/docs/users#the-users-page) and clicks "Reset", confirming with their own password. The "2FA" badge in the list shows who uses two-factor authentication. The user then logs in with their password, and can turn it on again.

> [!WARNING]
> Before resetting it, make sure the request really comes from that person: this is exactly what somebody who stole a password would ask for.

When no administrator can log in, reset the account from the command line:

```bash
php artisan adminphp:two-factor:reset claire@atelier-morel.fr
```

## Requiring It

By default, everyone chooses. To require two-factor authentication, set `ADMINPHP_2FA_REQUIRED` in your `.env`, or `two_factor.required` in `config/adminphp.php`:

```dotenv
ADMINPHP_2FA_REQUIRED=admin
```

| Value | Who must turn it on |
| --- | --- |
| `false` (default) | Nobody |
| `admin` | Administrators |
| `true` | Everybody |

Any other value requires it from everybody, rather than being ignored.

A user who has not turned it on yet reaches only the page that does it, right after logging in, then continues to the page they asked for. The API refuses everything else with a `403`.

> [!WARNING]
> Run the migration before requiring it. Without its columns nobody can turn two-factor authentication on, and the users who must would be locked out.

## Access Keys of AI Assistants

An [AI assistant](/docs/mcp) works with an access key, without a code. This is why creating a key on "My account" asks for one, when the user has two-factor authentication.

When the site requires two-factor authentication from a user, their keys are refused with a `403` until they have turned it on. `adminphp:token` still creates a key for them, with a warning.

## The Application Key

The secret shared with the phone is encrypted with your application's `APP_KEY`. If you change that key, keep the old one in `APP_PREVIOUS_KEYS`:

```dotenv
APP_KEY=base64:new-key
APP_PREVIOUS_KEYS=base64:old-key
```

Otherwise the codes can no longer be checked, and each user must be reset from the command line.

## In Your Tests

The factory of the admin users has a `withTwoFactor()` state:

```php
use AdminPhp\Models\User;

$user = User::factory()->withTwoFactor()->create();

$user->hasTwoFactor(); // true
```

See [Testing Your Site](/docs/testing).
