<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Product;
use App\Models\KnowledgeBase;
use App\Models\Setting;

class KnowledgeBaseController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'products'); // products, knowledge, persona
        $products = Product::orderBy('created_at', 'desc')->get();
        $knowledgeItems = KnowledgeBase::orderBy('category', 'asc')->get();
        $settings = Setting::first();

        return Inertia::render('KnowledgeBase/Index', [
            'products' => $products,
            'knowledgeItems' => $knowledgeItems,
            'settings' => $settings,
            'activeTab' => $tab,
        ]);
    }

    /**
     * Store or Update Product
     */
    public function storeProduct(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|exists:products,id',
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100',
            'category' => 'required|string',
            'price' => 'required|numeric|min:0',
            'billing_period' => 'required|string',
            'description' => 'nullable|string',
            'features' => 'nullable|array',
            'stock_status' => 'required|string',
            'checkout_url' => 'nullable|url',
        ]);

        if (!empty($validated['id'])) {
            $product = Product::findOrFail($validated['id']);
            $product->update($validated);
        } else {
            Product::create($validated);
        }

        return redirect()->back()->with('success', 'Product catalog updated successfully!');
    }

    /**
     * Delete Product
     */
    public function deleteProduct(Product $product)
    {
        $product->delete();
        return redirect()->back()->with('success', 'Product removed from catalog');
    }

    /**
     * Store or Update Knowledge Base Item
     */
    public function storeKnowledge(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|exists:knowledge_bases,id',
            'title' => 'required|string|max:255',
            'category' => 'required|string',
            'content' => 'required|string',
            'keywords' => 'nullable|array',
        ]);

        if (!empty($validated['id'])) {
            $kb = KnowledgeBase::findOrFail($validated['id']);
            $kb->update($validated);
        } else {
            KnowledgeBase::create($validated);
        }

        return redirect()->back()->with('success', 'Knowledge base entry saved!');
    }

    /**
     * Delete Knowledge Base Item
     */
    public function deleteKnowledge(KnowledgeBase $knowledgeBase)
    {
        $knowledgeBase->delete();
        return redirect()->back()->with('success', 'Knowledge base entry deleted');
    }

    /**
     * Update AI Persona & Sales Strategy Prompts
     */
    public function updatePersona(Request $request)
    {
        $validated = $request->validate([
            'ai_persona_name' => 'required|string|max:255',
            'ai_persona_title' => 'required|string|max:255',
            'ai_tone' => 'required|string',
            'ai_temperature' => 'required|numeric|min:0|max:2',
            'ai_system_prompt' => 'nullable|string',
            'ai_auto_pilot' => 'required|boolean',
            'ai_qualify_leads' => 'required|boolean',
            'ai_book_meetings' => 'required|boolean',
        ]);

        $setting = Setting::first();
        if ($setting) {
            $setting->update($validated);
        }

        return redirect()->back()->with('success', 'AI Sales Persona configuration updated!');
    }
}
