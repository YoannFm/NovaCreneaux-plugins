<?php

namespace NovaPlugin\Livres\Models;

use App\Models\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use NovaPlugin\Livres\BookCovers;
use NovaPlugin\Livres\Isbn;

class Book extends Model
{
    protected $table = 'plugin_livres_books';
    protected $fillable = ['resource_id', 'title', 'author', 'isbn', 'publisher', 'edition', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'cover_checked_at' => 'datetime'];
    }

    /** Champs d'un livre (formulaire et import) ; l'ISBN est deja normalise (`Isbn::normalize`). */
    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'regex:/^\d{13}$/'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'edition' => ['nullable', 'string', 'max:100'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class)->withTrashed();
    }

    public function copies()
    {
        return $this->hasMany(Copy::class)->orderBy('code');
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    /** Recherche par titre, auteur ou ISBN (avec ou sans tirets). */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }
        $like = "%{$term}%";
        $isbn = Isbn::normalize($term) ?? preg_replace('/[^0-9X]/i', '', $term);

        return $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('author', 'like', $like)
            ->when(strlen($isbn) >= 4, fn (Builder $q) => $q->orWhere('isbn', 'like', "%{$isbn}%")));
    }

    /** Charge `active_loans_count` et `copies_count`, pour `total()` et `available()` sans requete par ligne. */
    public function scopeWithStock(Builder $query): Builder
    {
        return $query->withCount(['copies', 'loans as active_loans_count' => fn (Builder $q) => $q->active()]);
    }

    /** Livres que la bibliotheque possede (selon la gestion du catalogue). */
    public function total(Catalog $catalog): int
    {
        return $catalog->byCopies() ? ($this->copies_count ?? $this->copies()->count()) : $this->quantity;
    }

    /** Livres ni pretes ni reserves. */
    public function available(Catalog $catalog): int
    {
        return max(0, $this->total($catalog) - ($this->active_loans_count ?? $this->loans()->active()->count()));
    }

    public function coverUrl(): ?string
    {
        return $this->cover === null ? null : route('plugin.livres.cover', BookCovers::address($this->cover));
    }

    public function label(): string
    {
        return $this->author ? "{$this->title} ({$this->author})" : $this->title;
    }
}
