<?php

namespace App\Http\Controllers;

use App\Models\Fournisseurs;
use Illuminate\Http\Request;

class FournisseurController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $fournisseurs=Fournisseurs::with('produits')->get();
        return response()->json([
            'fournisseur'=>$fournisseurs
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validate=$request->validate(
            [
                'nom'=>'required|string',
                'telephone'=>'required|string',
                'adresse'=>'required|string',
                'email'=>'required|string',
            ]
        );
        $fournisseur=Fournisseurs::create($validate);
        return response()->json([
            'message'=>'Fournisseur crée avec succes',
            'data'=>$fournisseur
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $fournisseur=Fournisseurs::with('produits')->findOrFail($id);
            return response()->json([
                'fournisseur'=>$fournisseur,
                
            ]);
    
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
         $validate=$request->validate(
            [
                'nom'=>'required|string',
                'telephone'=>'required|string',
                'adresse'=>'required|string',
                'email'=>'required|string',
            ]
        );
        $fournisseur=Fournisseurs::findOrFail($id);
        $fournisseur->update($validate);
        return response()->json([
            'message'=>'fournisseur modifier avec succes',
            'data'=>$fournisseur
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
         $fournisseur=Fournisseurs::findOrFail($id);
        $fournisseur->delete();
        return response()->json([
            'message'=>'fournisseur supprimer avec succès',
            'data'=>$fournisseur
        ]);
    }
    public function ajouterProduit(Request $request, string $id)
    {
        $fournisseur = Fournisseurs::findOrFail($id);

        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'quantite' => 'required|integer|min:0',
            'prix' => 'required|numeric|min:0'
        ]);

        $produit = $fournisseur->produits()->create($validated);

        return response()->json([
            'message' => 'Produit ajouté avec succès',
            'data' => $produit
        ], 201);
    }
}
