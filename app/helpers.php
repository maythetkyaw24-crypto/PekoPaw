<?php

if (! function_exists('ks')) {
    /** Format an amount as Myanmar Kyat, e.g. ks(15000) => "15,000 Ks". */
    function ks(float|int|string|null $amount): string
    {
        return number_format((float) $amount).' '.config('shop.currency', 'Ks');
    }
}

if (! function_exists('label')) {
    /** Turn an enum value like "checked_in" into readable text, using the flowchart wording. */
    function label(?string $value): string
    {
        $words = [
            // orders (v2.2 delivery workflow; packed / shipped are the old names of the same steps)
            'pending' => 'Pending',
            'processing' => 'Processing',
            'ready_for_delivery' => 'Ready for delivery',
            'packed' => 'Ready for delivery',
            'handed_over' => 'Handed over to delivery',
            'shipped' => 'Handed over to delivery',
            'checked_in' => 'Arrived / in service',
            'service_finished' => 'Service finished',
            'return_requested' => 'Return requested',
        ];

        return $words[$value] ?? ucfirst(str_replace('_', ' ', (string) $value));
    }
}

if (! function_exists('pp_photos')) {
    /**
     * Site photos (free Unsplash licence). key => Unsplash photo id.
     * `php artisan peko:photos` downloads them into public/images/photos/{key}.jpg;
     * until then the pages load them straight from images.unsplash.com.
     */
    function pp_photos(): array
    {
        return [
            'hero-dogs'     => 'photo-1782022491533-267c13b410bf', // corgi + terrier in yellow flowers (portrait)
            'hero-cat-dog'  => 'photo-1623387641168-d9803ddd3f35', // tabby cat + puppy on grass
            'happy-run'     => 'photo-1534361960057-19889db9621e', // white poodle running on grass
            'spa-scissors'  => 'photo-1719464454959-9cf304ef4774', // groomer trimming a white poodle
            'spa-towel'     => 'photo-1611173622933-91942d394b04', // pomeranian in a pink towel
            'green-bandana' => 'photo-1678153184494-1f6fc14a673d', // shih tzu, green bandana (portrait)
            'corgi-shop'    => 'photo-1760596687383-887f0eeae71b', // corgi puppy in a pet shop
            'cat-blanket'   => 'photo-1541781774459-bb2af2f05b55', // cat asleep under a white duvet
            'cat-bed'       => 'photo-1541188495357-ad2dc89487f4', // ginger cat asleep in a pet bed
            'cat-corgi-bed' => 'photo-1546377791-2e01b4449bf0',   // ginger cat + corgi resting
            'care-hands'    => 'photo-1776880952098-1cc6dbbda513', // hands petting a happy dog
            'kitten-grass'  => 'photo-1757430757969-3d2b92025097', // silver tabby kitten (portrait)
            'kitten-paw'    => 'photo-1592194996308-7b43878e84a6', // kitten raising a paw (portrait)
        ];
    }
}

if (! function_exists('pp_photo')) {
    /** URL of a site photo: the local copy if downloaded, otherwise the Unsplash CDN (sized to $w). */
    function pp_photo(string $key, int $w = 1200): string
    {
        $file = 'images/photos/'.$key.'.jpg';
        if (is_file(public_path($file))) {
            return asset($file);
        }
        $id = pp_photos()[$key] ?? pp_photos()['happy-run'];

        return 'https://images.unsplash.com/'.$id.'?auto=format&fit=crop&q=80&w='.$w;
    }
}
