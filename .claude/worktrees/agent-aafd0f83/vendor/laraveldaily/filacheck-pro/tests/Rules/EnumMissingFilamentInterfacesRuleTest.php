<?php

use FilacheckPro\Rules\EnumMissingFilamentInterfacesRule;

afterEach(function () {
    \Illuminate\Container\Container::setInstance(null);
});

it('detects enum missing HasLabel via $casts property', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use App\Enums\StatusEnum;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'status' => StatusEnum::class,
    ];
}
PHP;

    $enumCode = <<<'PHP'
<?php
namespace App\Enums;

enum StatusEnum: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
            'app/Enums/StatusEnum.php' => $enumCode,
        ],
    );

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('StatusEnum', $violations);
    $this->assertViolationContains('HasLabel', $violations);
});

it('detects enum missing HasLabel via casts() method', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use App\Enums\StatusEnum;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => StatusEnum::class,
        ];
    }
}
PHP;

    $enumCode = <<<'PHP'
<?php
namespace App\Enums;

enum StatusEnum: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
            'app/Enums/StatusEnum.php' => $enumCode,
        ],
    );

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('StatusEnum', $violations);
});

it('passes when enum implements HasLabel', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use App\Enums\StatusEnum;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'status' => StatusEnum::class,
    ];
}
PHP;

    $enumCode = <<<'PHP'
<?php
namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StatusEnum: string implements HasLabel
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function getLabel(): string
    {
        return match($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
        };
    }
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
            'app/Enums/StatusEnum.php' => $enumCode,
        ],
    );

    $this->assertNoViolations($violations);
});

it('ignores built-in cast types', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'name' => 'string',
        'data' => 'array',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'amount' => 'float',
        'price' => 'decimal',
    ];
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
        ],
    );

    $this->assertNoViolations($violations);
});

it('ignores non-model classes', function () {
    $code = <<<'PHP'
<?php
namespace App\Services;

use App\Enums\StatusEnum;

class OrderService
{
    protected $casts = [
        'status' => StatusEnum::class,
    ];
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/OrderService.php' => $code,
        ],
        'app/Models',
    );

    $this->assertNoViolations($violations);
});

it('handles enum file not found gracefully', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use App\Enums\NonExistentEnum;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'status' => NonExistentEnum::class,
    ];
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
        ],
    );

    $this->assertNoViolations($violations);
});

it('handles cast to a regular class (not enum)', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'amount' => MoneyCast::class,
    ];
}
PHP;

    $castCode = <<<'PHP'
<?php
namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

class MoneyCast implements CastsAttributes
{
    public function get($model, $key, $value, $attributes) { return $value; }
    public function set($model, $key, $value, $attributes) { return $value; }
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
            'app/Casts/MoneyCast.php' => $castCode,
        ],
    );

    $this->assertNoViolations($violations);
});

it('detects multiple enums with only violating ones reported', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use App\Enums\StatusEnum;
use App\Enums\PriorityEnum;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'status' => StatusEnum::class,
        'priority' => PriorityEnum::class,
    ];
}
PHP;

    $statusEnum = <<<'PHP'
<?php
namespace App\Enums;

enum StatusEnum: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
PHP;

    $priorityEnum = <<<'PHP'
<?php
namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PriorityEnum: string implements HasLabel
{
    case High = 'high';
    case Low = 'low';

    public function getLabel(): string
    {
        return $this->name;
    }
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
            'app/Enums/StatusEnum.php' => $statusEnum,
            'app/Enums/PriorityEnum.php' => $priorityEnum,
        ],
    );

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('StatusEnum', $violations);
});

it('handles string FQCN in casts', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'status' => 'App\Enums\StatusEnum',
    ];
}
PHP;

    $enumCode = <<<'PHP'
<?php
namespace App\Enums;

enum StatusEnum: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
            'app/Enums/StatusEnum.php' => $enumCode,
        ],
    );

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('StatusEnum', $violations);
});

it('model with no casts produces no violations', function () {
    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['name', 'status'];
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
        ],
    );

    $this->assertNoViolations($violations);
});

it('detects enum missing multiple configured interfaces', function () {
    $app = new \Illuminate\Container\Container;
    \Illuminate\Container\Container::setInstance($app);
    $app->singleton('config', fn () => new \Illuminate\Config\Repository([
        'filacheck-pro' => [
            'enum-missing-filament-interfaces' => [
                'required_interfaces' => ['HasLabel', 'HasColor'],
            ],
        ],
    ]));

    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use App\Enums\StatusEnum;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'status' => StatusEnum::class,
    ];
}
PHP;

    $enumCode = <<<'PHP'
<?php
namespace App\Enums;

enum StatusEnum: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
            'app/Enums/StatusEnum.php' => $enumCode,
        ],
    );

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('HasLabel', $violations);
    $this->assertViolationContains('HasColor', $violations);
});

it('passes when enum implements all configured interfaces', function () {
    $app = new \Illuminate\Container\Container;
    \Illuminate\Container\Container::setInstance($app);
    $app->singleton('config', fn () => new \Illuminate\Config\Repository([
        'filacheck-pro' => [
            'enum-missing-filament-interfaces' => [
                'required_interfaces' => ['HasLabel', 'HasColor'],
            ],
        ],
    ]));

    $modelCode = <<<'PHP'
<?php
namespace App\Models;

use App\Enums\StatusEnum;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $casts = [
        'status' => StatusEnum::class,
    ];
}
PHP;

    $enumCode = <<<'PHP'
<?php
namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusEnum: string implements HasLabel, HasColor
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function getLabel(): string
    {
        return $this->name;
    }

    public function getColor(): string
    {
        return match($this) {
            self::Active => 'success',
            self::Inactive => 'danger',
        };
    }
}
PHP;

    $violations = $this->scanProject(
        new EnumMissingFilamentInterfacesRule,
        [
            'app/Models/Order.php' => $modelCode,
            'app/Enums/StatusEnum.php' => $enumCode,
        ],
    );

    $this->assertNoViolations($violations);
});
