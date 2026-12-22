<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Posts;
use App\Models\Headers;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class PostsController extends Controller
{
    public function index()
    {
        $registros = Posts::orderBy("created_at", "desc")->get();
        return view("posts.index", compact('registros'));
        
    }

    public function create()
    {
        return view("posts.create");
    }

    public function store(Request $request)
    {
        
        $valido = $request->validate([
            'header' => 'required|mimes:png,jpg,jpeg,gif',
            'titulo' => 'required|max:100',
            'slug' => ['required', 'unique:posts,slug', 'max:110'],
            'metaSeo' => 'max:100',
            'resumen' => 'max:220',
            'contenido' => '',
            'visible' => '',
            'fechaPublicacion' => '',
            'header_id' => '',
            'altText' => '',
        ], [], [
            
        ]);

        $header = new Headers;
        $header->ruta = $this->guardarImagen($request->file('header'));
        $header->altText = $request->input('altText');
        $header->save();

        
        //Asignarle la foto al post
        $valido["header_id"] = $header->id;

        //Hasta añadir fecha de publicacion:
        $valido["fechaPublicacion"] = Carbon::now();

        //Para incrustar el contenido con las html tags
        $valido["contenido"] = (string) $request->input("contenido");
        
        isset($valido["visible"]) && $valido["visible"] == "on" ? $valido["visible"]="S":$valido["visible"]="N";

        Posts::create($valido);
        
        return redirect()->route("posts.index")
                ->with("success", "Insertado correctamente");
    }

    // El panel no tiene ficha propia: /posts/{id o slug} lleva al post publicado
    public function show($id)
    {
        $post = Posts::where(ctype_digit($id) ? "id" : "slug", $id)->firstOrFail();

        return redirect("/blog/".$post->slug);
    }

    public function edit(Posts $post)
    {
        return view("posts.edit", compact("post"));
    }

    public function update(Request $request, Posts $post)
    {
        $valido = $request->validate([
            'header' => 'nullable|mimes:png,jpg,jpeg,gif',
            'altText' => 'nullable|max:100',
            'titulo' => 'required|max:100',
            'slug' => ['required', 'unique:posts,slug,'.$post->id, 'max:110'],
            'metaSeo' => 'max:100',
            'resumen' => 'max:220',
            'contenido' => '',
            'visible' => '',
        ], [], [
            
        ]);
        //Para incrustar el contenido con las html tags
        $valido["contenido"] = (string) $request->input("contenido");


        isset($valido["visible"]) && $valido["visible"] == "on" ? $valido["visible"]="S":$valido["visible"]="N";
        
        if ($request->hasFile('header')) {
            $header = new Headers;
            $header->ruta = $this->guardarImagen($request->file('header'));
            $header->altText = $request->input('altText');
            $header->save();
            $valido["header_id"] = $header->id;
        } elseif ($post->header) {
            $post->header->altText = $request->input('altText');
            $post->header->save();
        }

        $post->update($valido);
        
        return redirect()->route("posts.index")
                ->with("success", "Actualizado correctamente");
        
    }

    public function destroy($id)
    {
        
        Posts::where("id", $id)->delete();
        return redirect()->route("posts.index")
                ->with("success", "Borrado correctamente");
        
    }

    /** Guarda la imagen de cabecera en public/img/posts y devuelve su nombre. */
    private function guardarImagen(UploadedFile $file): string
    {
        // Sin espacios ni apóstrofos: el nombre va dentro de un url('...') de CSS.
        $nombre = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'imagen';
        $filename = date('Y-m-d_His_').$nombre.'.'.$file->extension();
        $file->move(public_path('img/posts'), $filename);

        // La compresión es opcional: si Tinify falla, se queda la original.
        if ($clave = config('services.tinify.key')) {
            try {
                \Tinify\setKey($clave);
                $filepath = public_path('img/posts/'.$filename);
                \Tinify\fromFile($filepath)->toFile($filepath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $filename;
    }

    public function subirImagen(Request $request){

        // Solo imágenes: lo subido queda público en el servidor.
        $request->validate(['file' => 'required|mimes:png,jpg,jpeg,gif,webp']);

        // $imgpath = request()->file->store("posts", "public");
        // // $imgpath = $request->file('file')->storeAs("public", "nombre.png");

        // $url = asset('storage/public/'.$imgpath);

        $file = $request->file('file');
        //File Name
        $file->getClientOriginalName();

        //Display File Extension
        $file->getClientOriginalExtension();

        //Display File Real Path
        $file->getRealPath();

        //Display File Size
        $file->getSize();

        //Display File Mime Type
        $file->getMimeType();

        //Move Uploaded File
        $destinationPath = 'img/posts/';
        $filename = date('Y-m-d_').$file->getClientOriginalName();
        $file->move($destinationPath, $filename);

        $filepath = public_path($destinationPath.$filename);
 
        try {
            \Tinify\setKey(config('services.tinify.key'));
            $source = \Tinify\fromFile($filepath);
            // $source->preserve("copyright", "creation");
            [$width, $height] = getimagesize($filepath);
            if($width > $height){
                $resized = $source->resize(array(
                    "method" => "scale",
                    "width" => 500
                ));
            }else{
                $resized = $source->resize(array(
                    "method" => "scale",
                    "height" => 400
                ));
            }
            $resized->toFile($filepath);
        } catch(\Tinify\AccountException $e) {
            // Verify your API key and account limit.
            // return response()->json(["location" =>$e->getMessage()]);
        } catch(\Tinify\ClientException $e) {
            // Check your source image and request options.
            // return response()->json(["location" =>$e->getMessage()]);
        } catch(\Tinify\ServerException $e) {
            // Temporary issue with the Tinify API.
            // return response()->json(["location" =>$e->getMessage()]);
        } catch(\Tinify\ConnectionException $e) {
            // A network connection error occurred.
            // return response()->json(["location" =>$e->getMessage()]);
        } catch(Exception $e) {
            // Something else went wrong, unrelated to the Tinify API.
            // return redirect('upload')->with('error', $e->getMessage());
        }

        $url = asset($destinationPath.$filename);
        
        return response()->json(["location" => $url]);
        
    }

    public function mostrarPost($postUrl){

        $post = Posts::where("slug", $postUrl)->first();

        $postAnterior = null;
        $postPosterior = null;

        if($post){
            $postAnterior = Posts::where("id", "<", $post->id)->where("visible", "S")->orderByDesc("id")->first();
            $postPosterior = Posts::where("id", ">", $post->id)->where("visible", "S")->orderBy("id")->first();
            $recientes = Posts::with("header")->where("visible", "S")->where("id", "!=", $post->id)
                ->orderByDesc("fechaPublicacion")->limit(5)->get();
            return view("mostrarPost", compact("post", "postAnterior", "postPosterior", "recientes"));
        }else{
            abort(404);
        }

        
    }
}
