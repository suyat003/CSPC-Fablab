# Ink Consumption

> Para sa simpleng paliwanag na may diagram, worked example, at mga sagot sa
> posibleng tanong ng panel, buksan ang
> [HowFabLabMeasuresInk.html](HowFabLabMeasuresInk.html) sa browser.

Walang fixed na ink amount per order o per element ang system. Sinusukat
niya yung mismong artwork ng customer at kinukwenta kung gaano karami ng
bawat printer ink (Cyan, Magenta, Yellow, Black) ang gagamitin ng print.

Pero sa order review, naka-on agad ang **No ink**, kaya walang ink na
mababawas maliban kung i-off ito ng admin: tingnan ang [No ink](#no-ink).
Pag in-off, **by size** ang default: sumusunod ang FabLab sa sizing, hindi
sa dami ng ink ng mismong design. Tingnan ang
[By size o measured](#by-size-o-measured).

```
ink per item (ml) = coverage × printable area (cm²) × rate (ml/cm²)
ink per line (ml) = ink per item × quantity ordered
```

## How it works

1. **The studio exports the artwork.** Pag na-save ang design, nire-render
   ng design studio yung shapes, text, at images ng customer nang mag-isa
   sa transparent na canvas, walang damit at walang finish. Yung "flat
   print" na ito ang pinapadala sa server kasama ng share ng canvas na
   printable panels.

2. **The server measures coverage.** Bawat pixel ng flat print, kino-convert
   mula RGB papuntang CMYK at tinitimbang ayon sa opacity nito. Transparent
   na pixel ay wala, white ay walang ink. Yung totals, dini-divide sa
   printable pixels, kaya lumalabas kung ilang fraction ng printable area
   ang natatakpan ng bawat ink. Nase-save ang result sa design, at
   itinatabi yung flat print para makita ng reviewer kung ano yung sinukat.

3. **Coverage becomes square centimetres.** Bawat product may printable
   area sa cm², inilalagay ng admin sa product form. Ini-scale ito ng size
   factor ng in-order na size (Customization Pricing). Medium ay 1.0.

4. **Square centimetres become millilitres.** Bawat ink channel may rate na
   ml per cm² ng solid coverage, nase-set sa Customization Pricing →
   Sublimation ink, kasama ng raw-material bottle na pinagkukunan nito.
   Default ay 0.0025 ml/cm². Dapat i-calibrate nang isang beses: timbangin
   ang bottle, mag-print ng solid 10 × 10 cm square, timbangin ulit,
   i-divide sa 100.

5. **The order screen shows the working.** Bawat ink bottle sa order,
   pinapakita yung coverage, area, rate, at quantity, halimbawa:

   ```
   Shirt: 4.2% Magenta coverage of 900 cm² (measured from the print, size M) × 0.0025 ml/cm² × 3 items
   ```

   Pwedeng i-correct ng reviewer ang kahit anong figure bago mag-approve.

6. **Stock moves like any other material.** Sa approval, nire-reserve yung
   millilitres mula sa bottle at nire-record sa Usage Log. Pag nilipat sa
   production ang order, nagiging consumed. Pag na-cancel, binabaliktad.
   Hindi papayagan ang approval kung magiging negative ang bottle.

## By size o measured

Sa order review, pag naka-off ang [No ink](#no-ink), may pagpipilian sa
itaas ng Materials Required: **By size** o **Measured from the artwork**
(ICTU suggestion #5). **By size** ang default.

- **By size.** Hindi tinitingnan ang artwork. Bawat ink ay ipinapalagay na
  tumatakip ng set na share ng printable area, nase-set sa Customization
  Pricing → Sublimation ink ("covered, by size"). Default: Cyan 30%,
  Magenta 30%, Yellow 25%, Black 15%. Pareho ang formula, iba lang ang
  coverage:

  ```
  ink per item (ml) = coverage by size × printable area (cm²) × rate (ml/cm²)
  ```

  Kaya ang ink ay depende lang sa product at sa in-order na size.
- **Measured.** Gaya ng nasa itaas: sinusukat ang artwork.

Pag pinalitan ang switch, nire-reload ang figures. Nire-record sa order kung
alin ang pinili (`orders.ink_basis`); ang mga order na na-review bago
nagkaroon ng switch ay measured.

## No ink

Katabi ng Ink, may **No ink** switch. Naka-on ito sa simula, gaya ng
hiningi ng client, kaya wala sa Materials Required ang ink at hindi
mababawas sa raw materials ang ink ng order: yung mga bottle na naka-link
sa ink channels (Customization Pricing → Sublimation ink), saan man
manggaling, pati yung ink na nasa bill of materials mismo ng product. Yung
ibang materials, nababawas pa rin.

Kung gagamit ng ink ang order, i-off ang No ink. Babalik ang ink, by size
(sizing pa rin ang sinusunod), at kung design ang order, lalabas ang By
size o Measured na pagpipilian. Pag in-on at in-off ulit, babalik sa
napili bago nito. Kapag naka-on pa rin pag-approve, nire-record ito sa
order bilang `orders.ink_basis` = `none`, at kung may ink sana ang order,
sinasabi ng materials panel ng staff na walang ink na nabawas.

## Notes

- Yung mga design na na-save bago pa nagkaroon ng flat-print export ay
  **estimated** mula sa recipe nila, at nilalabel ito ng order screen.
- Kung walang printable area ang product, o walang ink channel na naka-link
  sa bottle, babalik ang order sa per-element na bill of materials.
- Kung measured ang ink, nilalaktawan yung bill-of-materials ink lines para
  sa item na yun, kaya hindi kailanman doble ang bawas sa bottle.
- Yung ink na nagamit sa head cleaning at test prints, mano-manong
  nire-record sa Usage Log.

## Code

| Piece | File |
|---|---|
| Flat-print export | `backend/public/js/customizer/rendering.js` |
| Measuring on save | `backend/app/Http/Controllers/Concerns/SavesCustomDesign.php` |
| Coverage and millilitres | `backend/app/Services/InkEstimator.php` |
| Channels and rates | `backend/app/Models/InkChannel.php` |
| Reserve, consume, reverse | `backend/app/Services/OrderStockService.php` |
| No ink, by size o measured (sa review) | `Order::inkBasis()` (naka-on agad ang No ink), `OrderStockService::requirements()`, `Admin\OrderController::review()`, `partials/order-materials-panel.blade.php` |
