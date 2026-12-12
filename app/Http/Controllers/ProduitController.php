<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\Request;

class ProduitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {   
        $produits=Produit::all();
       return response()->json([
           'produits'=>$produits
       ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validate=$request->validate(
            [
                'nom'=>'required|string|max:255',
                'quantite'=>'required|integer|min:0',
                'prix'=>'required|numeric|min:0'
            ]
        );
        $produit=Produit::create($validate);
        return response()->json([
            'message'=>'Produit crée avec succes',
            'data'=>$produit
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $produit=Produit::findOrFail($id);
        
            return response()->json([
                'produit'=>$produit
            ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $produit=Produit::findOrFail($id);
        $validate=$request->validate([
                'nom'=>'required|string|max:255',
                'quantite'=>'required|integer|min:0',
                'prix'=>'required|numeric|min:0'
        ]);
        $produit->update($validate);
        return response()->json([
            'message'=>'produit modifié avec succès',
            'data'=>$produit
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $produit=Produit::findOrFail($id);
        $produit->delete();
        return response()->json([
            'message'=>'produit supprimer avec succès',
            'data'=>$produit
        ]);
    }
}
