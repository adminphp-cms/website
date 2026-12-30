# Users and Roles

- [Introduction](#introduction)
- [Separate Users](#separate-users)
    - [The adminphp Guard](#the-adminphp-guard)
    - [The Users Table](#the-users-table)
- [Roles and Abilities](#roles-and-abilities)
    - [Administrator and Editor](#administrator-and-editor)
    - [The MANAGE_USERS and MANAGE_SETTINGS Abilities](#the-manage-users-and-manage-settings-abilities)
- [Creating a User from the Command Line](#creating-a-user-from-the-command-line)
- [The Users Page](#the-users-page)
    - [Inviting a User](#inviting-a-user)
    - [Invitation Expiration](#invitation-expiration)
    - [Editing a User](#editing-a-user)
    - [Deactivating a User](#deactivating-a-user)
- [Login and Forgotten Passwords](#login-and-forgotten-passwords)
- [The My Account Page](#the-my-account-page)
- [Restricting Access to the Admin](#restricting-access-to-the-admin)
- [Emails](#emails)
    - [Changing the Texts](#changing-the-texts)
    - [Changing the Layout](#changing-the-layout)
- [Users in Your Code](#users-in-your-code)

## Introduction

The people who work in the admin are AdminPHP users, distinct from the users of your site. Each has a role: administrators also manage the other users and the [settings](/docs/settings), while editors work on content.

The first administrator is created from the command line. The following ones are invited by email from the "Users" page of the admin, and choose their own password.

## Separate Users

### The adminphp Guard

Admin users log in with their own session guard, `adminphp`, and their own provider, `adminphp_users`. A visitor logged in to your site with the `web` guard therefore has no access to the admin, and an editor logged in to the admin is not logged in on the site.

AdminPHP adds this guard to the `auth` configuration at boot, unless your application already defines a guard with that name. The name can be changed in `config/adminphp.php`:

```php
'guard' => 'adminphp',
```

To get the guard or the logged-in user, go through `AdminPhp` rather than writing the name of the guard:

```php
use AdminPhp\AdminPhp;

$adminPhp = app(AdminPhp::class);

$adminPhp->guardName(); // "adminphp"
$adminPhp->guard();     // The session guard
$adminPhp->user();      // The logged-in AdminPHP user, or null
```

### The Users Table

Users live in the `adminphp_users` table (with the `table_prefix` of the configuration), model `AdminPhp\Models\User`. Its columns:

| Column | Contents |
| --- | --- |
| `id` | ULID identifier |
| `name` | Name displayed in the admin and in the version history |
| `email` | Login address, unique |
| `password` | Hashed password, `null` until an invited user has chosen one |
| `role` | `admin` or `editor` (`AdminPhp\Enums\UserRole` enum) |
| `remember_token` | "Stay logged in" token |
| `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_last_step`, `two_factor_enabled_at` | [Two-factor authentication](/docs/two-factor): the secret and the recovery codes are encrypted |
| `last_login_at` | Last login |
| `deactivated_at` | Date of deactivation, `null` for an active account |

The tokens of "forgot password" links and invitations are stored in the `adminphp_password_reset_tokens` table.

## Roles and Abilities

### Administrator and Editor

The `AdminPhp\Enums\UserRole` enum has two cases:

| Role | Value | What it can do |
| --- | --- | --- |
| `UserRole::Editor` | `editor` | Creates, edits, publishes, and deletes the content of all modules, manages the media library, edits their own account |
| `UserRole::Admin` | `admin` | Everything an editor does, plus the "Users" and "Settings" pages |

An editor does not see the "Users" and "Settings" links in the menu, and the API responds with `403` if they call their URLs. There are no per-module permissions: all users have access to all content.

`label()` returns the name of the role in the [admin language](/docs/admin-language) ("Administrator", "Editor"):

```php
use AdminPhp\Enums\UserRole;

UserRole::Editor->label(); // "Editor"
```

### The MANAGE_USERS and MANAGE_SETTINGS Abilities

AdminPHP declares two Laravel abilities (*gates*), whose names are constants of `AdminPhp`:

| Constant | Name | Granted to |
| --- | --- | --- |
| `AdminPhp::MANAGE_USERS` | `adminphp.manage-users` | An active administrator |
| `AdminPhp::MANAGE_SETTINGS` | `adminphp.manage-settings` | An active administrator |

They protect the routes of the users and settings API. In your own code, pass the admin user to `Gate::forUser()`, because the default guard of your routes is the site's:

```php
use AdminPhp\AdminPhp;
use Illuminate\Support\Facades\Gate;

$adminPhp = app(AdminPhp::class);

if (Gate::forUser($adminPhp->user())->allows(AdminPhp::MANAGE_SETTINGS)) {
    // ...
}
```

The model also answers directly:

```php
$user->isAdmin();   // Administrator role
$user->isActive();  // Not deactivated
```

## Creating a User from the Command Line

The `adminphp:user` command creates a user. Without arguments, it asks for the email, the name, and the password (8 characters minimum, except in the `local` environment, where any password will do). A new user is an administrator by default:

```bash
php artisan adminphp:user
```

The email is given as an argument, the rest as options:

```bash
php artisan adminphp:user claire@atelier-morel.fr --name="Claire Morel" --password="a-long-password"
php artisan adminphp:user paul@atelier-morel.fr --name="Paul" --role=editor
```

| Argument or option | Description |
| --- | --- |
| `email` | Email of the user to create, or whose password to change |
| `--name` | Name displayed in the admin |
| `--password` | Password, asked for if missing |
| `--role` | `admin` (the default for a new user) or `editor` |

With the email of an existing user, the command changes their password, and their name or role if you provide them. This is the solution when the last administrator has lost their password and does not receive emails:

```bash
php artisan adminphp:user claire@atelier-morel.fr --password="new-password"
```

> [!WARNING]
> The command does not reactivate a deactivated account: reactivate it from the "Users" page.

## The Users Page

Administrators manage the other users from "Administration" › "Users". The list shows each user's name, email, role, status ("Active", "Invitation sent", or "Deactivated"), and last login, with a search field. Your own row carries the "You" badge, and a "2FA" badge marks the users of [two-factor authentication](/docs/two-factor).

### Inviting a User

The "Invite" button opens a form: name, email, and role. "Send invitation" creates the account, without a password, and sends the person an email with a "Choose my password" link. The email is lowercased, and an address that already has an account is rejected.

The link leads to the "Welcome" page of the admin, where the person chooses their password. They are then logged in. Until they do, their status remains "Invitation sent" and they cannot log in.

In the form of an invited user, "Resend invitation" sends a new link, which replaces the previous one.

### Invitation Expiration

An invitation link stays valid for 7 days, and a "forgot password" link for 60 minutes. Both durations are set in minutes in `config/adminphp.php`:

```php
'passwords' => [
    'reset_expire' => 60,
    'invitation_expire' => 60 * 24 * 7,
],
```

The invitation email states the duration in days. An expired link displays "This link is no longer valid. Ask for a new one.": an administrator then resends the invitation.

> [!NOTE]
> These durations are read at boot, when AdminPHP declares its two *password brokers*, `adminphp_users` and `adminphp_invitations` (the `AdminPhp::PASSWORD_BROKER` and `AdminPhp::INVITATION_BROKER` constants). If your `auth.passwords` configuration already defines a broker with that name, yours is the one that applies.

### Editing a User

Click a user to change their name, email, or role. Nobody can change their own role: an administrator cannot remove their own rights by mistake.

For a user who lost their phone and their recovery codes, "Reset" turns off their [two-factor authentication](/docs/two-factor#a-lost-phone). It asks for your own password.

There is no way to delete a user: an account that should no longer be used is deactivated. This way, their name stays attached to the versions and media they created.

### Deactivating a User

"Deactivate" cuts off a user's access, without touching what they did:

- they can no longer log in;
- if they are logged in, they are logged out on their next request (the API responds with `401`);
- their "Stay logged in" cookies become worthless;
- they no longer receive a "forgot password" link, and a link they already received is rejected.

Nobody can deactivate themselves. "Reactivate" restores access, with the same password.

## Login and Forgotten Passwords

The login page asks for the email and the password, with a "Stay logged in" checkbox. After five failed attempts for the same email from the same IP address, it makes the user wait.

The "Forgot your password?" link sends an email with a link to choose a new password. The response is the same whether or not the address has an account, so as not to reveal who has access to the admin. Choosing the new password logs the user in, and invalidates the "Stay logged in" cookies of their other browsers.

Users of [two-factor authentication](/docs/two-factor) then enter a code, after the password as after choosing a new one.

When a session expires while someone is writing, the admin asks for the password over the page: nothing they wrote is lost.

Link requests are limited to 5 per minute, and password changes to 10 per minute.

## The My Account Page

Each user, editor or administrator, manages their own account from their name at the bottom of the menu, on the "My account" page:

- **Profile**: name and login email. Changing the email requires the current password.
- **Appearance**: the admin theme, "System", "Light", or "Dark". This choice is specific to the browser.
- **Password**: current password, new password (8 characters minimum), and confirmation. The "Stay logged in" cookies of the other browsers become worthless: they will have to log in again.
- **Two-factor authentication**: a code from the user's phone after the password. See [Two-Factor Authentication](/docs/two-factor).
- **AI assistants**: the keys that let Claude, Codex, or another assistant work with the account. This card shows only when the [MCP server](/docs/mcp) is installed.

## Restricting Access to the Admin

By default, any active, logged-in AdminPHP user can access the admin. `auth()` adds your own condition, for example an IP address range or a company network. The closure receives the request and returns `true` to let it through:

```php
use AdminPhp\AdminPhp;
use Illuminate\Http\Request;

public function boot(AdminPhp $adminPhp): void
{
    $adminPhp->auth(fn (Request $request): bool => str_starts_with($request->ip(), '10.0.'));
}
```

The condition is checked on every API request of a logged-in user, after authentication. When it returns `false`, the API responds with `403`.

The admin path, its domain, and its middleware can also be set in `config/adminphp.php` (`path`, `domain`, `middleware`): a separate domain or a middleware from your application is another way to restrict access.

## Emails

AdminPHP sends three kinds of emails, as Laravel notifications through the `mail` channel:

| Notification | Sent when |
| --- | --- |
| `AdminPhp\Notifications\InvitationNotification` | An administrator invites someone, or resends an invitation |
| `AdminPhp\Notifications\ResetPasswordNotification` | Someone requests a "forgot password" link |
| `AdminPhp\Notifications\TwoFactorNotification` | The two-factor authentication of a user changes, or a recovery code is used |

They are sent with your application's mail configuration (`MAIL_MAILER`, `MAIL_FROM_ADDRESS`...), and the site name in the subject of the invitation comes from `APP_NAME`. Their links lead to the admin, at the address in `APP_URL`: check it in production.

### Changing the Texts

The texts of the emails are in the `notifications.php` translation file, in the [admin language](/docs/admin-language). Publish the translations to edit them:

```bash
php artisan vendor:publish --tag=adminphp-lang
```

Then change the lines you want in `lang/vendor/adminphp/en/notifications.php`:

```php
return [
    'greeting' => 'Hello :name,',
    'invitation' => [
        'subject' => 'Your access to the :app admin',
        'invited_by' => ':inviter invites you to join the :app admin.',
        'invited' => 'You are invited to join the :app admin.',
        'action' => 'Choose my password',
        'expires' => 'This link is valid for :days days.',
    ],
    // ...
];
```

The available replacements are `:name` (the recipient), `:app` (the site name), `:inviter` (the person who invites), and `:days` and `:minutes` (the duration of the link).

### Changing the Layout

The emails use the Laravel notifications template. Publish it to change their layout, their logo, or their colors:

```bash
php artisan vendor:publish --tag=laravel-notifications
php artisan vendor:publish --tag=laravel-mail
```

## Users in Your Code

`AdminPhp\Models\User` is an ordinary Eloquent model. It has a factory, handy in your [tests](/docs/testing):

```php
use AdminPhp\Models\User;

$admin = User::factory()->create();                     // Administrator, password "password"
$editor = User::factory()->editor()->create();
$invited = User::factory()->invited()->create();        // Without a password
$former = User::factory()->deactivated()->create();
$protected = User::factory()->withTwoFactor()->create(); // Asked for a code
```

Its methods:

| Method | Description |
| --- | --- |
| `isAdmin()` | The user has the administrator role |
| `isActive()` | The user is not deactivated |
| `hasTwoFactor()` | The user has turned on two-factor authentication |
| `mustTurnOnTwoFactor()` | The site requires it from the user, who has not turned it on yet |
| `hasPendingInvitation()` | The user has not chosen a password yet |
| `deactivate()` | Deactivates the account and invalidates its "Stay logged in" cookies |
| `activate()` | Reactivates the account |
