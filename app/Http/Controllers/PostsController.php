<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Posts;
use App\Models\Headers;
use Carbon\Carbon;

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
        if($request->file('header')){
            $file = $request->file('header');
            $filename = date('Y-m-d_').$file->getClientOriginalName();
            $file->move(public_path('img/posts/'), $filename);
            
            $filepath = public_path('img/posts/'.$filename);
            try {
                \Tinify\setKey(env("TINIFY_API_KEY"));
                $source = \Tinify\fromFile($filepath);
                $source->toFile($filepath);
            } catch(Exception $e) {
                // Something else went wrong, unrelated to the Tinify API.
            } 
            $header->ruta = $filename;
            $header->altText = $valido["altText"];
        }
    
        $header->save();

        
        //Asignarle la foto al post
        $valido["header_id"] = $header->id;

        //Hasta añadir fecha de publicacion:
        $valido["fechaPublicacion"] = Carbon::now();

        //Para incrustar el contenido con las html tags
        $valido["contenido"] = $_POST["contenido"];
        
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
            'titulo' => 'required|max:100',
            'slug' => ['required', 'unique:posts,slug,'.$post->id, 'max:110'],
            'metaSeo' => 'max:100',
            'resumen' => 'max:220',
            'contenido' => '',
            'visible' => '',
        ], [], [
            
        ]);
        //Para incrustar el contenido con las html tags
        $valido["contenido"] = $_POST["contenido"];


        isset($valido["visible"]) && $valido["visible"] == "on" ? $valido["visible"]="S":$valido["visible"]="N";
        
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

    public function subirImagen(Request $request){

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
            \Tinify\setKey(env("TINIFY_API_KEY"));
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
            $postAnterior = Posts::where("id", "<", $post->id)->where("visible", "S")->first();
            $postPosterior = Posts::where("id", ">", $post->id)->where("visible", "S")->first();
            return view("mostrarPost", compact("post", "postAnterior", "postPosterior"));
        }else{
            abort(404);
        }

        
    }
}
