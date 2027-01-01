<?php

namespace App\Models;

use App\Mcp\Permission;
use App\Services\AiAccess;
use Database\Factories\AiConnectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

/**
 * An AI app that a user has let in, and what it may do there.
 */
class AiConnection extends Model
{
    /** @use HasFactory<AiConnectionFactory> */
    use HasFactory;

    private const REQUEST_KEY = 'ai_connection';

    protected $fillable = ['user_id', 'client_id', 'name', 'permissions', 'timezone', 'last_used_at'];

    protected $casts = [
        'permissions' => 'array',
        'last_used_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The app making this request, or null when a person is.
     */
    public static function current(): ?self
    {
        return request()->attributes->get(self::REQUEST_KEY);
    }

    public function makeCurrent(): void
    {
        request()->attributes->set(self::REQUEST_KEY, $this);
    }

    /**
     * What the user chose, as far as the admin still allows it. Asked anew each
     * time, so that taking a permission away works at once.
     *
     * @return array<int, Permission>
     */
    public function granted(): array
    {
        $allowed = array_column(app(AiAccess::class)->allowedFor($this->user), 'value');

        return Permission::among(array_intersect($this->permissions, $allowed));
    }

    public function allows(Permission $permission): bool
    {
        return in_array($permission, $this->granted(), true);
    }

    /**
     * Whether the app can still get in, or has to be connected again.
     */
    public function isLive(): bool
    {
        return Passport::refreshToken()->newQuery()
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->whereIn('access_token_id', $this->tokens()->select('id'))
            ->exists();
    }

    /**
     * Shuts the app out at once, and forgets it.
     */
    public function disconnect(): void
    {
        AuditLog::record('ai_disconnected', $this->user, "Disconnected the AI app {$this->name}");

        DB::transaction(function (): void {
            Passport::refreshToken()->newQuery()->whereIn('access_token_id', $this->tokens()->select('id'))->update(['revoked' => true]);
            $this->tokens()->update(['revoked' => true]);
            Passport::authCode()->newQuery()->where('user_id', $this->user_id)->where('client_id', $this->client_id)->update(['revoked' => true]);
            $this->delete();
        });
    }

    private function tokens()
    {
        return Passport::token()->newQuery()->where('user_id', $this->user_id)->where('client_id', $this->client_id);
    }
}
