<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'phone', 'address', 'division_id', 'district_id', 'is_admin', 'is_guest', 'sms_reminders_enabled', 'previous_due'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasMedia
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, InteractsWithMedia, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_guest' => 'boolean',
            'sms_reminders_enabled' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Outstanding due balance across this customer's due/partial orders,
     * plus any carried-over previous due (column, not cash — §10.1).
     * Single source for the Collect Cash form's max, the card's hide
     * condition, and the header's Total Due figure.
     */
    public function dueBalance(): float
    {
        return round((float) $this->previous_due + (float) $this->orders()
            ->whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])
            ->where('due_amount', '>', 0)
            ->sum('due_amount'), 0);
    }

    public function smsReminders(): HasMany
    {
        return $this->hasMany(SmsReminder::class, 'customer_id');
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function wishlist()
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    public function hasWishlisted(Product $product): bool
    {
        return $this->wishlist()->where('products.id', $product->id)->exists();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(256)
            ->height(256)
            ->sharpen(10);
    }

    /**
     * URL of the customer's profile photo (thumb conversion), or null when
     * they haven't uploaded one yet.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->getFirstMedia('avatar')?->getUrl('thumb');
    }
}
