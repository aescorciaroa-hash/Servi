<?php

namespace App\Http\Resources;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de un negocio para los componentes Alpine (directorio, mapa y asistente).
 *
 * @mixin Business
 */
class BusinessResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'category' => $this->category_label ?? $this->category?->label ?? 'Comercio Local',
            'categoryId' => $this->category_id,
            'rating' => $this->ratingLabel(),
            'reviews' => (int) $this->reviews_count,
            'location' => $this->location ?? 'Yaguará',
            'address' => $this->address,
            'phone' => $this->phone,
            'distance' => $this->distance ?? '0.5 km',
            'type' => $this->type,
            'verified' => (bool) $this->verified,
            'featured' => $this->isFeatured(),
            'whatsappUrl' => $this->whatsappNumber() ? 'https://wa.me/'.$this->whatsappNumber() : null,
            'callUrl' => $this->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone) : null,
            'directionsUrl' => $this->directionsUrl(),
            'responseTime' => $this->response_time,
            'schedule' => $this->schedule,
            'paymentMethods' => $this->payment_methods ?? [],
            'image' => $this->cover_image ?: ($this->image_banner ?: $this->avatar),
            'bannerImage' => $this->image_banner,
            'avatar' => $this->avatar,
            // Versiones livianas para las tarjetas del directorio
            'imageSmall' => \App\Support\Thumb::url($this->cover_image ?: ($this->image_banner ?: $this->avatar), 640),
            'avatarSmall' => \App\Support\Thumb::url($this->avatar, 320),
            'highlights' => $this->highlights ?? [],
            'isOpen' => (bool) $this->is_open,
            'availabilityNote' => $this->availability_note ?: 'Atendiendo normalmente',
            'url' => route('provider.show', $this->id),
            'products' => $this->whenLoaded('products', fn () => $this->products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'price' => (float) $product->price,
                'unit' => $product->unit ?? 'unidad',
                'description' => $product->description,
                'image' => $product->image,
                'isAvailable' => (bool) $product->is_available,
            ])->values(), []),
        ];
    }
}
