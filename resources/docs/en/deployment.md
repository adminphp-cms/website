# Deployment

- [Introduction](#introduction)
- [Checklist](#checklist)
- [Environment Variables](#environment-variables)
- [Admin Files](#admin-files)
- [Migrations](#migrations)
- [Media Library](#media-library)
    - [Public Disk](#public-disk)
    - [Cloud Storage](#cloud-storage)
    - [Image Processing](#image-processing)
- [Queue](#queue)
- [Emails](#emails)
- [First Account](#first-account)
- [Optimization](#optimization)

## Introduction

An AdminPHP site is deployed like any Laravel application: on Laravel Cloud, Forge, a VPS, or shared hosting with PHP. This page covers what the admin adds to an ordinary deployment.

## Checklist

- Environment variables are set, including `APP_URL`.
- The admin files are published on every update.
- Migrations have been run.
- The storage link exists, or the media library is on a cloud disk.
- GD or Imagick is installed.
- A worker processes the queue.
- Emails are sent (invitations, forgotten passwords).
- A first administrator account exists.

## Environment Variables

All of them are optional; these are the ones that matter most in production:

```dotenv
APP_URL=https://www.example.com

ADMINPHP_PATH=admin
ADMINPHP_DOMAIN=
ADMINPHP_SITE_URL=
ADMINPHP_LOCALE=en

ADMINPHP_MEDIA_DISK=public
ADMINPHP_IMAGE_DRIVER=gd
ADMINPHP_MEDIA_QUEUE=

ADMINPHP_2FA_REQUIRED=false
```

| Variable | Purpose |
| --- | --- |
| `ADMINPHP_PATH` | The admin's address, `admin` by default |
| `ADMINPHP_DOMAIN` | A domain dedicated to the admin (`admin.example.com`) |
| `ADMINPHP_SITE_URL` | The site's address, for the "View site" link, if it is not `APP_URL` |
| `ADMINPHP_LOCALE` | The admin's language |
| `ADMINPHP_MEDIA_DISK` | The media library's disk |
| `ADMINPHP_IMAGE_DRIVER` | `gd` or `imagick` |
| `ADMINPHP_MEDIA_QUEUE` | The queue connection for image copies |
| `ADMINPHP_2FA_REQUIRED` | Who must use [two-factor authentication](/docs/two-factor): `false`, `admin`, or `true` |

See [Configuration](/docs/configuration).

## Admin Files

The admin ships compiled: its files are published to `public/vendor/adminphp`. Republish them on every package update. The `laravel-assets` tag includes them, and the `composer.json` of a Laravel application already publishes that tag after every `composer update`:

```json
"post-update-cmd": [
    "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
]
```

If your deployment runs `composer install` (without `update`), publish them in the deployment script:

```bash
php artisan vendor:publish --tag=adminphp-assets --force
```

> [!WARNING]
> Admin files from an old version combined with the code of a new one produce a broken admin. If you do not version `public/vendor`, publish them on every deployment.

## Migrations

```bash
php artisan migrate --force
```

After an AdminPHP update, `adminphp:install` first publishes the package's new migrations. Do this locally and commit them, rather than in production. See [Upgrading](/docs/upgrade).

## Media Library

### Public Disk

By default, files go to the `public` disk, in `storage/app/public/adminphp`. Create the link to `public/storage` once per server:

```bash
php artisan storage:link
```

This folder must survive deployments: with a release-based deployment (Envoyer, Deployer), share `storage` between releases.

### Cloud Storage

On a platform without a persistent disk, or with several servers, use Amazon S3 or a compatible service. Install its adapter first:

```bash
composer require league/flysystem-aws-s3-v3
```

Then add `visibility` to the `s3` disk of `config/filesystems.php`. The site shows the files at their own address: without it, they are uploaded as private and the images do not load.

```php
's3' => [
    // …
    'visibility' => 'public',
    'throw' => true, // The reason of a failure goes to the logs
],
```

The bucket must accept public ACLs. For example, for [Exoscale](https://www.exoscale.com/object-storage/), with a bucket `my-site` in the zone `ch-gva-2`:

```dotenv
ADMINPHP_MEDIA_DISK=s3
AWS_ACCESS_KEY_ID=…
AWS_SECRET_ACCESS_KEY=…
AWS_DEFAULT_REGION=ch-gva-2
AWS_BUCKET=my-site
AWS_ENDPOINT=https://sos-ch-gva-2.exo.io
AWS_URL=https://my-site.sos-ch-gva-2.exo.io
```

When the disk refuses a file, the editor sees an error and nothing is added to the media library. When it refuses a responsive copy, the site shows the original: once the disk works, run `php artisan adminphp:media:regenerate`.

> [!NOTE]
> If a compatible service refuses the checksums that recent AWS SDKs add to every upload, also set `'request_checksum_calculation' => 'when_required'` and `'response_checksum_validation' => 'when_required'` on the disk.

### Image Processing

Responsive copies are made by GD or Imagick: install the matching PHP extension, with WebP support. After changing `adminphp.media.sizes`, the format, or the quality, regenerate the copies:

```bash
php artisan adminphp:media:regenerate
```

## Queue

The copies of an uploaded image are made on the queue, so that the upload stays fast. In production, run a worker:

```bash
php artisan queue:work
```

With Supervisor, Forge, or Laravel Cloud workers, it restarts on its own. Restart it after a deployment:

```bash
php artisan queue:restart
```

> [!NOTE]
> With `QUEUE_CONNECTION=sync`, the copies are made during the upload: convenient locally, slower for large images. While waiting for their copies, images are displayed at their original size.

## Emails

Invitations and password reset links are sent by email. Configure a mail service (`MAIL_MAILER`, `MAIL_FROM_ADDRESS`, and so on): without one, a new editor cannot activate their account.

## First Account

On a new server, create the first administrator from the command line. Later ones are invited from the admin.

```bash
php artisan adminphp:user
```

## Optimization

As with any Laravel application:

```bash
php artisan optimize
```

This command caches the configuration, routes, events, and views, admin included. After a configuration change in production, run it again.
