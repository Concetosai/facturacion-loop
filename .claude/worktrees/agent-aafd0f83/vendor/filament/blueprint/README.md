# Filament Blueprint

**A Laravel Boost extension that helps AI agents produce accurate, detailed
implementation plans for Filament.**

You can find out more about AI-assisted development with Blueprint in our
[documentation](https://filamentphp.com/docs/introduction/ai).

### Setup

First, install Blueprint using Composer:

```bash
composer config repositories.filament composer https://packages.filamentphp.com/composer
composer config --auth http-basic.packages.filamentphp.com "YOUR_EMAIL_ADDRESS" "YOUR_LICENSE_KEY"
composer require filament/blueprint --dev
```

Then run the Boost installer and select **Filament** and **Filament Blueprint**
when prompted:

```bash
php artisan boost:install
```

To verify installation, check your `AGENTS.md`, `CLAUDE.md`, or similar file for
a new **Filament Blueprint** section.

## Usage

1. Enable **planning mode** in your AI agent (Claude Code, Cursor, etc.)
2. Ask the agent to create a **Filament Blueprint** for your feature

Example prompt:

```
Create a Filament Blueprint for an order management system.

Orders belong to customers and have many order items. Each order has a status
(pending, confirmed, shipped, delivered, cancelled), shipping address, and
optional notes. Order items reference products with quantity and unit price.

I need to search orders by customer name and filter by status and date range.
The order form should calculate line totals automatically as items are added.
Only admins can delete orders, and orders can only be cancelled if not yet shipped.
```

The agent will produce a detailed specification document ready for direct
implementation, no guessing required.
