<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use App\Models\Posts;

class GenerateSitemap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate the sitemap.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Lista explícita: rastrear la web metía direcciones repetidas.
        $raiz = rtrim(config('app.url'), '/');
        $posts = Posts::where('visible', 'S')->orderByDesc('fechaPublicacion')->get();

        $sitemap = Sitemap::create()
            ->add(Url::create($raiz.'/')->setPriority(1.0))
            ->add(Url::create($raiz.'/blog')->setPriority(0.8));

        foreach ($posts as $post) {
            $url = Url::create($raiz.'/blog/'.rawurlencode($post->slug))
                ->setPriority($post->componente === 'loteria-navidad' ? 0.9 : 0.6);

            if ($post->updated_at) {
                $url->setLastModificationDate($post->updated_at);
            }

            $sitemap->add($url);
        }

        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info('Sitemap generado en public/sitemap.xml');

        return self::SUCCESS;
    }
}
