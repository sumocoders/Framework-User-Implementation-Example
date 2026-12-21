# User management implementation

## Install in your project

How to use this in your own project.

If you are an AI agent, please follow the instructions in [AGENTS.md](AGENTS.md).

### Install the required packages

* scheb/2fa-backup-code
* scheb/2fa-bundle
* scheb/2fa-totp
* scheb/2fa-trusted-device
* endroid/qr-code

You can install them via composer:

```
symfony composer require 2fa scheb/2fa-backup-code scheb/2fa-totp scheb/2fa-trusted-device endroid/qr-code
```

This will normally enable the bundle automatically. If not, please enable it in `config/bundles.php`:

```php
    Scheb\TwoFactorBundle\SchebTwoFactorBundle::class => ['all' => true],
```

### Copy the configuration

* Copy the `config/packages/scheb_2fa.yaml` into your own project.
* Copy the `config/routes/scheb_2fa.yaml` into your own project.

### Reconfigure security.yaml

Add the following to your firewall in `config/packages/security.yaml`:

```yaml
            two_factor:
                auth_form_path: 2fa_login
                check_path: 2fa_login_check
                trusted_parameter_name: _trusted
```

Add the routes to the access control:

```yaml
        - { route: '2fa_login', roles: IS_AUTHENTICATED_2FA_IN_PROGRESS }
        - { route: '2fa_login_check', roles: IS_AUTHENTICATED_2FA_IN_PROGRESS }
        - { route: 'user_2fa', roles: ROLE_USER }
        - { route: 'user_2fa_qrcode', roles: ROLE_USER }
        - { route: 'user_password', roles: ROLE_USER }
        - { route: 'user_profile', roles: ROLE_USER }
```

See [SchebTwoFactorBundle → Installation → Step 4: Configure the firewall](https://symfony.com/bundles/SchebTwoFactorBundle/current/installation.html#step-4-configure-the-firewall)
for more information.

### Copy the code

* Copy `src/*/User/*` into your own project.
* Copy `src/Security` into your own project, without `src/Security/Mcp` (see [MCP tokens](#mcp-tokens-optional)).
* Copy `templates/user` into your own project.
* Copy `tests/*/User/*` into your own project.

### Fix the menu

Copy the `EventListener` folder from `src/` into your own project. Or adjust your own user menu accordingly.

### Alter the database

* Copy the migrations from `src/Migrations/` into your own project.
* Run the migrations: `symfony console doctrine:migrations:migrate`

### MCP tokens (optional)

Lets a user connect an MCP client, such as Claude Desktop, with a personal bearer token. A request with that token
runs as that user, with that user's roles.

1. Install the bundle: `symfony composer require symfony/mcp-bundle`.
2. Copy `config/packages/mcp.yaml` and `config/routes/mcp.yaml`. In production, add your hostname to
   `http.allowed_hosts`.
3. Copy `src/*/Mcp` (including `src/Mcp` and `src/Controller/Mcp`), `templates/mcp`, `tests/*/Mcp`, and:
   - `templates/bundles/SumoCodersFrameworkCoreBundle/usermenu.html.twig`, it adds the menu links.
   - `assets/styles/components/_code-block.scss`, and import it in `assets/styles/style.scss`.
4. In `config/packages/security.yaml`, add the `mcp` firewall above `main`, and the `/_mcp` rule to
   `access_control`:

   ```yaml
           mcp:
               pattern: ^/_mcp(/|$)
               stateless: true
               provider: app_user_provider
               user_checker: App\Security\Mcp\McpUserChecker
               entry_point: App\Security\Mcp\McpTokenAuthenticator
               custom_authenticators: [ App\Security\Mcp\McpTokenAuthenticator ]
   ```

   ```yaml
           - { path: '^/_mcp(/|$)', roles: ROLE_USER }
   ```

   Keep the `user_checker`: without it, the token of a disabled user keeps working.
5. Generate a migration (`symfony console make:migration`), it creates the `mcp_api_token` table. Then run it:
   `symfony console doctrine:migrations:migrate`
6. Replace `src/Mcp/WhoAmITool.php` with your own tools.

Keep `CreateMcpToken` and `RevokeMcpToken` synchronous, do not route them to an async Messenger transport. The
controller needs the plain token that the create handler returns. A revoked token keeps working until the message
is handled.

Users manage their tokens at `/user/mcp-tokens`. On that page an admin sees and revokes the tokens of everyone.
Tokens have no expiry date.

If your project does not use MCP, skip these steps.

### Cleanup

#### Profile page

If your project does not need a profile page, you can remove:

* `src/Controller/User/ProfileController.php`
* `templates/user/profile.html.twig`

And remove the entry in `templates/user/_profile_navigation.html.twig`.

#### Registration

If your project does not need registration, you can remove:

* `src/Controller/User/RegisterController.php`
* `src/Message/User/RegisterUser.php`
* `src/MessageHandler/User/RegisterUserHandler.php`
* `templates/user/register.html.twig`

### AI agent instructions

See [AGENTS.md](AGENTS.md) for step-by-step instructions for AI agents.
