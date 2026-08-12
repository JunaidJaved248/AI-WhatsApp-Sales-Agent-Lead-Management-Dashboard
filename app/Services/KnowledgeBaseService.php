<?php

namespace App\Services;

use App\Models\Product;
use App\Models\KnowledgeBase;
use App\Models\Setting;

class KnowledgeBaseService
{
    /**
     * Retrieve relevant knowledge base entries & products formatted for AI context
     */
    public function getContextForQuery(string $userMessage): string
    {
        $products = Product::where('is_active', true)->get();
        $knowledgeItems = KnowledgeBase::where('is_active', true)->get();

        $context = "=== OFFICIAL COMPANY PRODUCT CATALOG & PRICING ===\n";
        foreach ($products as $p) {
            $featuresStr = is_array($p->features) ? implode(', ', $p->features) : $p->features;
            $context .= "- Product: {$p->name} (SKU: {$p->sku})\n";
            $context .= "  Price: {$p->currency} \${$p->price} ({$p->billing_period})\n";
            $context .= "  Category: {$p->category} | Stock: {$p->stock_status}\n";
            $context .= "  Description: {$p->description}\n";
            $context .= "  Key Features: {$featuresStr}\n";
            if ($p->checkout_url) {
                $context .= "  Booking / Checkout Link: {$p->checkout_url}\n";
            }
            $context .= "\n";
        }

        $context .= "\n=== KNOWLEDGE BASE & OBJECTION HANDLING GUIDELINES ===\n";
        foreach ($knowledgeItems as $kb) {
            $context .= "[Category: {$kb->category}] {$kb->title}\n";
            $context .= "{$kb->content}\n\n";
        }

        return $context;
    }

    /**
     * Search products by keyword
     */
    public function searchProducts(string $query)
    {
        return Product::where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('category', 'like', "%{$query}%");
            })
            ->get();
    }
}
