<?php

namespace Database\Factories;

use App\Mcp\Permission;
use App\Models\AiConnection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiConnection>
 */
class AiConnectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'client_id' => fake()->uuid(),
            'name' => 'Claude',
            'permissions' => array_column(Permission::cases(), 'value'),
            'timezone' => 'UTC',
        ];
    }
}
