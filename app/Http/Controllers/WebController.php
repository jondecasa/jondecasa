<?php

namespace App\Http\Controllers;

use App\Models\Posts;
use Illuminate\Http\Request;

class WebController extends Controller
{
    public function index(){
        $posts = Posts::where('visible', 'S')->orderByDesc('fechaPublicacion')->limit(3)->get();

        return view('inicio', compact('posts'));
    }
    public function politicaPrivacidad(){
        return view('legal.politicaPrivacidad');
    }
    public function politicaCookies(){
        return view('legal.politicaCookies');
    }
    
    public function indexLogued(){
        return view("layouts.logued");
    }
}
