<?php

namespace App\Http\Controllers;

class HomeController extends Controller
{
    /** The home page data ($products, $packages, $roomTypes, $reviews) is supplied by a view composer in AppServiceProvider. */
    public function index()
    {
        return view('home');
    }
}
