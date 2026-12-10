<?php

namespace Tests\Feature;

use App\Models\Consignee;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\ConsignerSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerDetailsLutIgstCorrectionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Consignee $consignee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            UserSeeder::class,
            ConsignerSeeder::class,
        ]);

        $this->user = User::first();
        $this->consignee = Consignee::first();
    }

    /**
     * 1. Test Buyer Details: Exporter Classification and Form Changes
     */
    public function test_buyer_details_exporter_classification_and_form(): void
    {
        // 1. Create Buyer / Consignee with 'Exporter' classification
        $response = $this->actingAs($this->user)->post(route('consignees.store'), [
            'name' => 'GLOBAL EXPORT TRADING CORP',
            'entity_type' => 'Exporter',
            'registered_address' => '100 Harbor Boulevard, Suite 500, Mumbai, Maharashtra - 400001',
            'tax_code' => '27AAACG0000A1Z5',
            'phone' => '+91 22 6600 1100',
            'email' => 'exports@globaltrading.com',
            'status' => 'Active',
        ]);

        $response->assertSessionHasNoErrors();
        $buyer = Consignee::where('name', 'GLOBAL EXPORT TRADING CORP')->firstOrFail();
        $this->assertEquals('Exporter', $buyer->entity_type);
        $this->assertEquals('777705052052', $buyer->bank_account_no);

        // 2. View create form - ensure removed fields are not displayed as form inputs
        $createView = $this->actingAs($this->user)->get(route('consignees.create'));
        $createView->assertStatus(200);
        $createView->assertSee('<option value="Exporter"', false);

        // 3. View index table - ensure 'AD Code & Bank' column is removed from table header
        $indexView = $this->actingAs($this->user)->get(route('consignees.index'));
        $indexView->assertStatus(200);
        $indexView->assertDontSee('AD Code & Bank');
    }

    /**
     * 2. Test LUT Invoice: Complete Buyer Name, ISO Cert, LUT No, Third Party, Stuff Details & Round Off
     */
    public function test_lut_invoice_corrections(): void
    {
        $longBuyerName = 'RELIANCE GLOBAL STONE INTERNATIONAL IMPORT EXPORT TRADING ENTERPRISES PRIVATE LIMITED OF VIETNAM & SOUTHEAST ASIA REGION';

        $items = [
            [
                'item_no' => 1,
                'marks_numbers' => '20 FCL ( 1 )',
                'container_no' => 'MSCU1234567',
                'trailer_no' => 'TN01AA1111',
                'stuff_details' => 'FACTORY STUFFED UNDER CUSTOMS SUPERVISION / EPCG-0530009842',
                'description' => 'POLISHED GRANITE SLABS',
                'hsn_code' => '68022390',
                'quantity' => 100.555,
                'rate' => 25.250,
                'amount' => 2539.01,
            ],
        ];

        $postData = [
            'invoice_number' => 'RG-LUT-TEST-2026',
            'invoice_date' => '23.11.2026',
            'invoice_format' => 'LUT',
            'delivery_term' => 'CIF',
            'currency' => 'USD',
            'exchange_rate' => 94.20,
            'consignee_mode' => 'consigner',
            'consigner_id' => $this->consignee->id,
            'consignee_name' => $longBuyerName,
            'buyer_name' => $longBuyerName,
            'buyer_address' => 'District 1, Ho Chi Minh City, Vietnam',
            'lut_no' => 'UNDER LUT NO - 06/LUT/2026-2027 DT: 01.04.2026',
            'iso_certification' => 'ISO 9001:2015 IC/9534879/26',
            'scheme_party_name' => 'RELIANCE GRANITO WORKS PRIVATE LIMITED',
            'container_number' => 'MSCU1234567',
            'items_json' => json_encode($items),
        ];

        $storeResponse = $this->actingAs($this->user)->post(route('invoices.store'), $postData);
        $storeResponse->assertSessionHasNoErrors();

        $invoice = Invoice::where('invoice_number', 'RG-LUT-TEST-2026')->firstOrFail();

        // 1. Complete Buyer Name saved without truncation
        $this->assertEquals($longBuyerName, $invoice->consignee_name);
        $this->assertEquals($longBuyerName, $invoice->buyer_name);

        // 2. ISO Certification & LUT Number persisted permanently
        $this->assertEquals('ISO 9001:2015 IC/9534879/26', $invoice->iso_certification);
        $this->assertEquals('UNDER LUT NO - 06/LUT/2026-2027 DT: 01.04.2026', $invoice->lut_no);

        // 3. Amount and Round Off calculation
        $this->assertEquals(2539.01, $invoice->total_amount);
        $this->assertEquals(2539, $invoice->rounded_amount);
        $this->assertStringContainsString('TWO THOUSAND FIVE HUNDRED THIRTY NINE US DOLLARS ONLY', $invoice->amount_in_words);

        // 4. View show page
        $showResponse = $this->actingAs($this->user)->get(route('invoices.show', $invoice));
        $showResponse->assertStatus(200);

        // LUT Number visible
        $showResponse->assertSee('UNDER LUT NO - 06/LUT/2026-2027 DT: 01.04.2026');
        // ISO Cert visible
        $showResponse->assertSee('ISO 9001:2015 IC/9534879/26');
        // Third Party Details line is removed
        $showResponse->assertDontSee('THIRD PARTY DETAILS :');
        // Vehicle No. is displayed in invoice view
        $showResponse->assertSee('TN01AA1111');
        // Manufactured/Supplied By row visible
        $showResponse->assertSee('MANUFACTURED/SUPPLIED BY', false);
        $showResponse->assertSee('FACTORY STUFFED UNDER CUSTOMS SUPERVISION / EPCG-0530009842');

        // 4b. Packing list view shows Vehicle No.
        $packingResponse = $this->actingAs($this->user)->get(route('invoices.packing-list', $invoice));
        $packingResponse->assertStatus(200);
        $packingResponse->assertSee('Vehicle No.');
        $packingResponse->assertSee('TN01AA1111');

        // 5. Test reopen / edit page: ensure values remain available
        $editResponse = $this->actingAs($this->user)->get(route('invoices.edit', $invoice));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('ISO 9001:2015 IC/9534879/26');
        $editResponse->assertSee('UNDER LUT NO - 06/LUT/2026-2027 DT: 01.04.2026');
    }

    /**
     * 3. Test IGST Invoice: 18% IGST calculation, Removal of LUT and Stuff Details
     */
    public function test_igst_invoice_corrections_and_calculation(): void
    {
        $items = [
            [
                'item_no' => 1,
                'marks_numbers' => '20 FCL ( 1 )',
                'container_no' => 'IGSTU9876543',
                'trailer_no' => 'GJ03AA9999',
                'description' => 'PORCELAIN GLAZED TILES',
                'hsn_code' => '69072100',
                'quantity' => 1000.000,
                'rate' => 10.000,
                'amount' => 10000.00,
            ],
        ];

        $postData = [
            'invoice_number' => 'RG-IGST-TEST-2026',
            'invoice_date' => '23.11.2026',
            'invoice_format' => 'IGST',
            'delivery_term' => 'CIF',
            'currency' => 'USD',
            'exchange_rate' => 90.00,
            'igst_rate' => 18.00,
            'consignee_mode' => 'consigner',
            'consigner_id' => $this->consignee->id,
            'consignee_name' => $this->consignee->name,
            'container_number' => 'IGSTU9876543',
            'items_json' => json_encode($items),
        ];

        $storeResponse = $this->actingAs($this->user)->post(route('invoices.store'), $postData);
        $storeResponse->assertSessionHasNoErrors();

        $invoice = Invoice::where('invoice_number', 'RG-IGST-TEST-2026')->firstOrFail();

        // Calculations:
        // USD total: 10000.00
        $this->assertEquals(10000.00, $invoice->total_amount);
        $this->assertEquals(10000, $invoice->rounded_amount);
        // Taxable INR: 10000 * 90 = 900,000.00
        $this->assertEquals(900000.00, $invoice->taxable_value_inr);
        // IGST (18%) INR: 900,000 * 0.18 = 162,000.00
        $this->assertEquals(162000.00, $invoice->igst_amount_inr);
        // Amount in words matches rounded total
        $this->assertEquals('TEN THOUSAND US DOLLARS ONLY', $invoice->amount_in_words);

        // Show page:
        $showResponse = $this->actingAs($this->user)->get(route('invoices.show', $invoice));
        $showResponse->assertStatus(200);

        // LUT Number is removed from IGST invoice view
        $showResponse->assertDontSee('UNDER LUT NO');
        // Stuff Details / EPC column is removed from IGST invoice table
        $showResponse->assertDontSee('<th class="p-1" style="border-right: 1px solid #000;" id="tableStuffHeader">Stuff Details / EPC</th>', false);
        // IGST 18% displayed
        $showResponse->assertSee('162,000.00');
    }

    /**
     * 4. Test Export Product Line Items: Goods presets, HSN mappings, and INR IGST calculation
     */
    public function test_export_product_lines_presets_and_inr_igst(): void
    {
        // 1. Verify invoice create page has all preset goods and auto HSN options
        $createView = $this->actingAs($this->user)->get(route('invoices.create'));
        $createView->assertStatus(200);
        $createView->assertSee('Polished Granite Slabs (68022390)');
        $createView->assertSee('Granite (68022390)');
        $createView->assertSee('Porcelain Glazed Tiles (69072100)');
        $createView->assertSee('Tiles (69072100)');
        $createView->assertSee('Marble (68022190)');
        $createView->assertSee('Marble Tiles (68022190)');

        // 2. Test INR Invoice with 18% IGST
        $items = [
            [
                'item_no' => 1,
                'packages' => 120,
                'container_no' => 'INRU1234567',
                'description' => 'MARBLE TILES',
                'hsn_code' => '68022190',
                'quantity' => 500.000,
                'rate' => 200.000,
                'amount' => 100000.00,
            ],
        ];

        $postData = [
            'invoice_number' => 'RG-INR-IGST-2026',
            'invoice_date' => '27.11.2026',
            'invoice_format' => 'IGST',
            'delivery_term' => 'FOB',
            'currency' => 'INR',
            'exchange_rate' => 1.00,
            'igst_rate' => 18.00,
            'consignee_mode' => 'consigner',
            'consigner_id' => $this->consignee->id,
            'consignee_name' => $this->consignee->name,
            'container_number' => 'INRU1234567',
            'items_json' => json_encode($items),
        ];

        $storeResponse = $this->actingAs($this->user)->post(route('invoices.store'), $postData);
        $storeResponse->assertSessionHasNoErrors();

        $invoice = Invoice::where('invoice_number', 'RG-INR-IGST-2026')->firstOrFail();

        // 100,000 + 18% IGST (18,000) = 118,000 Total INR
        $this->assertEquals(100000.00, $invoice->taxable_value_inr);
        $this->assertEquals(18000.00, $invoice->igst_amount_inr);
        $this->assertStringContainsString('ONE LAKH RUPEES ONLY', $invoice->amount_in_words);

        $showResponse = $this->actingAs($this->user)->get(route('invoices.show', $invoice));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('118,000.00');
        $showResponse->assertSee('ONE LAKH EIGHTEEN THOUSAND RUPEES ONLY');
        // Check packages displayed in Marks & Nos
        $showResponse->assertSee('120 Pieces');
    }

    /**
     * 5. Test Post-IGST Round Off Calculation and Display
     */
    public function test_post_igst_round_off_calculation_and_display(): void
    {
        $calcService = new \App\Services\InvoiceCalculationService();
        $items = [
            [
                'item_no' => 1,
                'quantity' => 518.69,
                'rate' => 31.666,
                'amount' => 16425.27,
            ],
        ];

        // Rounded USD: 16425.00; Taxable: 16425 * 94.20 = 1547235.00; IGST 18%: 278502.30; Raw total: 1825737.30 -> Rounded: 1825737.00
        $totals = $calcService->calculateTotals($items, 'IGST', 'USD', 94.20, 18.00, 'nearest');
        $this->assertEquals(1547235.00, $totals['taxable_value_inr']);
        $this->assertEquals(278502.30, $totals['igst_amount_inr']);
        $this->assertEquals(1825737.00, $totals['total_inr_with_igst']);

        // Taxable Value INR itself rounds off when exchange rate produces decimals (e.g. 16152 * 93.65 = 1512634.80 -> 1512635.00)
        $roundedTaxable = $calcService->calculateTotals([['quantity' => 1, 'rate' => 16152.00, 'amount' => 16152.00]], 'IGST', 'USD', 93.65, 18.00, 'nearest');
        $this->assertEquals(1512635.00, $roundedTaxable['taxable_value_inr']);

        $postData = [
            'invoice_number' => 'RG-IGST-ROUNDOFF-2026',
            'invoice_date' => '27.11.2026',
            'invoice_format' => 'IGST',
            'delivery_term' => 'CIF',
            'currency' => 'USD',
            'exchange_rate' => 94.20,
            'igst_rate' => 18.00,
            'round_off_mode' => 'nearest',
            'consignee_mode' => 'consigner',
            'consigner_id' => $this->consignee->id,
            'consignee_name' => $this->consignee->name,
            'items_json' => json_encode($items),
        ];

        $this->actingAs($this->user)->post(route('invoices.store'), $postData)->assertSessionHasNoErrors();
        $invoice = Invoice::where('invoice_number', 'RG-IGST-ROUNDOFF-2026')->firstOrFail();

        $showResponse = $this->actingAs($this->user)->get(route('invoices.show', $invoice));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('id="displayIgstAmount"', false);
        $showResponse->assertSee('278,502.30');
        $showResponse->assertSee('id="displayIgstRoundOff"', false);
        $showResponse->assertSee('-₹ 0.30');
        $showResponse->assertSee('id="displayTotalInrWithIgst"', false);
        $showResponse->assertSee('1,825,737.00');

        $editResponse = $this->actingAs($this->user)->get(route('invoices.edit', $invoice));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('id="displayIgstRoundOff"', false);
        $editResponse->assertSee('id="displayTotalInrWithIgst"', false);
    }

    /**
     * 6. Test Duplicate Invoice Number Validation (Create & Edit)
     */
    public function test_duplicate_invoice_number_validation(): void
    {
        $items = [
            [
                'item_no' => 1,
                'quantity' => 100.000,
                'rate' => 20.000,
                'amount' => 2000.00,
            ],
        ];

        $baseData = [
            'invoice_number' => 'RG-DUP-001',
            'invoice_date' => '27.11.2026',
            'invoice_format' => 'LUT',
            'delivery_term' => 'CIF',
            'currency' => 'USD',
            'exchange_rate' => 94.20,
            'consignee_mode' => 'consigner',
            'consigner_id' => $this->consignee->id,
            'items_json' => json_encode($items),
        ];

        $this->actingAs($this->user)->post(route('invoices.store'), $baseData)->assertSessionHasNoErrors();
        $first = Invoice::where('invoice_number', 'RG-DUP-001')->firstOrFail();

        // Create view lists RG-DUP-001 in existingInvoiceNumbersSet
        $createView = $this->actingAs($this->user)->get(route('invoices.create'));
        $createView->assertStatus(200);
        $createView->assertSee('RG-DUP-001');
        $createView->assertSee('validateInvoiceNumber');

        // Attempting to store duplicate invoice number fails validation
        $dupStore = $this->actingAs($this->user)->post(route('invoices.store'), $baseData);
        $dupStore->assertSessionHasErrors(['invoice_number']);

        // Create second invoice with unique number
        $secondData = array_merge($baseData, ['invoice_number' => 'RG-DUP-002']);
        $this->actingAs($this->user)->post(route('invoices.store'), $secondData)->assertSessionHasNoErrors();
        $second = Invoice::where('invoice_number', 'RG-DUP-002')->firstOrFail();

        // Updating second invoice to first's number fails validation
        $dupUpdate = $this->actingAs($this->user)->put(route('invoices.update', $second), $baseData);
        $dupUpdate->assertSessionHasErrors(['invoice_number']);

        // Updating first invoice keeping its own number succeeds
        $ownUpdate = $this->actingAs($this->user)->put(route('invoices.update', $first), $baseData);
        $ownUpdate->assertSessionHasNoErrors();
    }
}
