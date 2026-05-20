<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    //Seller Ratings
    public function sellerRating(Request $request)
    {

        $request->validate([
            'user_id'=> 'required',
            'seller_id' => 'required',
            'gig_id' => 'required',
            'order_id' => 'required',
            'ratings'=> 'required',
            'comments'=> 'required'
        ]);
        $rating =Rating::create([
            'user_id'=>$request->user_id,
            'seller_id'=>$request->seller_id,
            'gig_id'=>$request->gig_id,
            'order_id'=>$request->order_id,
            'ratings'=>$request->ratings,
            'comments'=>$request->comments
        ]);

        return response([
            "status" => true,
            "message" => "Rating Created successfully",
            "data" => $rating
        ], 200);

    }
    public  function ratingList(Request $request )
    {

        $data = Rating::with('seller', 'user','gig','order')->get();
        return response([
            "status" => true,
            "message" => "Ratings get successfully",
            "data" => $data
        ], 200);
    }
    public  function sellerRatingList(Request $request )
    {

        $data = Rating::where('seller_id', $request->userId)->with('seller', 'user','gig','order')->get();
        return response([
            "status" => true,
            "message" => "Ratings get successfully",
            "data" => $data
        ], 200);
    }
    public  function userRatingList(Request $request )
    {

        $data = Rating::where('user_id', $request->user_id)->with('seller', 'user','gig','order')->get();
        return response([
            "status" => true,
            "message" => "Ratings get successfully",
            "data" => $data
        ], 200);
    }
    public  function gigRatingList(Request $request )
    {

        $data = Rating::where('gig_id', $request->gig_id)->with('seller', 'user','gig','order')->get();


        return response([
            "status" => true,
            "message" => "Ratings get successfully",
            "data" => $data
        ], 200);
    }
    public  function orderRatingList(Request $request )
    {

        $data = Rating::where('order_id', $request->order_id)->with('seller', 'user','gig','order')->get();

        return response([
            "status" => true,
            "message" => "Ratings get successfully",
            "data" => $data
        ], 200);
    }

}
