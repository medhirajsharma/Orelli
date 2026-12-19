<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice {{ 'INV-' . $order->order_number }} — {{ $settings['brand_name'] ?? 'Orelli Coffee' }}</title>
<style>
  :root {
    --brand: {{ $settings['color_brand'] ?? '#154734' }};
    --ink: #11221A;
    --mute: #5B6B62;
    --line: #E2E7E3;
    --bg: #F6F8F5;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    padding: 24px;
    font-family: 'Figtree', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background: var(--bg);
    color: var(--ink);
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .toolbar {
    max-width: 820px;
    margin: 0 auto 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
  }
  .btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: #fff;
    color: var(--ink);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
  }
  .btn-primary {
    background: var(--brand);
    border-color: var(--brand);
    color: #fff;
  }
  .sheet {
    max-width: 820px;
    margin: 0 auto;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 36px;
    box-shadow: 0 12px 30px rgba(17, 34, 26, 0.06);
  }
  .header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 24px;
    border-bottom: 2px solid var(--line);
    padding-bottom: 24px;
  }
  .brand-row {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .brand-mark {
    width: 42px;
    height: 42px;
    border-radius: 999px;
    background: var(--brand);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 20px;
  }
  .brand-logo {
    max-height: 44px;
    width: auto;
    object-fit: contain;
  }
  .company-name {
    font-size: 20px;
    font-weight: 800;
    margin: 0;
  }
  .muted { color: var(--mute); font-size: 12px; line-height: 1.5; }
  .inv-meta { text-align: right; }
  .inv-title {
    margin: 0;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: 0.04em;
    color: var(--brand);
    text-transform: uppercase;
  }
  .meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    padding: 24px 0;
    border-bottom: 1px solid var(--line);
  }
  .box-label {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--mute);
    margin-bottom: 6px;
  }
  .box-val { font-size: 13px; line-height: 1.55; }
  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 24px;
  }
  thead th {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--mute);
    text-align: left;
    padding: 10px 8px;
    border-bottom: 2px solid var(--line);
  }
  thead th.num, tbody td.num { text-align: right; }
  tbody td {
    padding: 12px 8px;
    font-size: 13px;
    border-bottom: 1px solid var(--line);
    vertical-align: top;
  }
  .item-title { font-weight: 700; }
  .item-sub { font-size: 11px; color: var(--mute); margin-top: 2px; }
  .sub-pill {
    display: inline-block;
    margin-top: 4px;
    background: #FFF6D6;
    color: #7A5800;
    font-size: 10px;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 999px;
  }
  .totals-wrap {
    margin-top: 20px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 24px;
  }
  .pay-box {
    flex: 1;
    background: var(--bg);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 14px 16px;
    font-size: 12px;
  }
  .totals {
    width: 300px;
    font-size: 13px;
  }
  .total-row {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
  }
  .total-grand {
    border-top: 2px solid var(--ink);
    margin-top: 6px;
    padding-top: 10px;
    font-size: 16px;
    font-weight: 800;
    color: var(--brand);
  }
  .footer {
    margin-top: 32px;
    padding-top: 16px;
    border-top: 1px dashed var(--line);
    text-align: center;
    font-size: 11px;
    color: var(--mute);
  }
  @media print {
    body { padding: 0; background: #fff; }
    .toolbar { display: none; }
    .sheet { border: none; box-shadow: none; padding: 12px; border-radius: 0; }
  }
</style>
</head>
<body>
@php
  $inr = fn (int $amt): string => '₹' . number_format($amt);
  $logoUrl = trim((string) ($settings['site_logo_light_url'] ?? ''));
  $companyLegal = (string) ($settings['company_legal_name'] ?? 'ORELLI (ECOMIRAI LLP)');
  $companyAddress = (string) ($settings['address'] ?? '');
  $supportEmail = (string) ($settings['support_email'] ?? 'info@ecomirai.co');
  $whatsapp = (string) ($settings['whatsapp_display'] ?? '+91 8356946128');
@endphp

<div class="toolbar">
  <a href="{{ $backUrl ?? route('admin.orders') }}" class="btn">&larr; {{ $backLabel ?? 'Back to Orders' }}</a>
  <div style="display:flex;gap:10px;">
    <button type="button" onclick="window.print()" class="btn btn-primary">Print / Save PDF Invoice</button>
  </div>
</div>

<div class="sheet">
  <div class="header">
    <div>
      <div class="brand-row">
        @if($logoUrl !== '')
          <img src="{{ $logoUrl }}" alt="{{ $companyLegal }}" class="brand-logo">
        @else
          <div class="brand-mark">O</div>
        @endif
        <div>
          <p class="company-name">{{ $companyLegal }}</p>
          <p class="muted" style="margin:2px 0 0;">{{ $settings['brand_full_name'] ?? 'Orelli Specialty Coffee' }}</p>
        </div>
      </div>
      <div class="muted" style="margin-top:10px;max-width:340px;">
        @if($companyAddress !== '')
          {{ $companyAddress }}<br>
        @endif
        Email: {{ $supportEmail }} &middot; Concierge: {{ $whatsapp }}
      </div>
    </div>

    <div class="inv-meta">
      <h1 class="inv-title">Tax Invoice</h1>
      <p style="margin:6px 0 2px;font-weight:800;font-size:14px;">INV-{{ $order->order_number }}</p>
      <p class="muted" style="margin:0;">
        Order #: <strong>{{ $order->order_number }}</strong><br>
        Order Date: <strong>{{ optional($order->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</strong><br>
        Fulfillment: <strong>{{ $order->status }}</strong>
      </p>
    </div>
  </div>

  <div class="meta-grid">
    <div>
      <div class="box-label">Billed &amp; Shipped To</div>
      <div class="box-val">
        <strong>{{ $order->customer_name }}</strong><br>
        {{ $order->shipping_address }}<br>
        {{ $order->city }}{{ $order->state ? ', '.$order->state : '' }} &ndash; {{ $order->pincode }}<br>
        Phone: {{ $order->customer_phone }}
        @if($order->customer_email)
          <br>Email: {{ $order->customer_email }}
        @endif
      </div>
    </div>
    <div>
      <div class="box-label">Payment &amp; Dispatch Details</div>
      <div class="box-val">
        Payment Method: <strong>{{ strtoupper($order->payment_method) }}</strong><br>
        Payment Status: <strong>{{ $order->payment_status ?: 'Pending' }}</strong><br>
        @if($order->razorpay_payment_id)
          Razorpay Ref: <span style="font-family:monospace;font-size:12px;">{{ $order->razorpay_payment_id }}</span><br>
        @endif
        @if($order->coupon_code)
          Promo Code Applied: <strong>{{ $order->coupon_code }}</strong>
        @endif
      </div>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th style="width:42px;">#</th>
        <th>Item &amp; Extraction / Cadence</th>
        <th class="num" style="width:70px;">Qty</th>
        <th class="num" style="width:110px;">Unit Price</th>
        <th class="num" style="width:120px;">Line Total</th>
      </tr>
    </thead>
    <tbody>
      @foreach(($order->items_json ?? []) as $idx => $item)
        @php
          $qty = max(1, (int) ($item['qty'] ?? 1));
          $unit = (int) ($item['price'] ?? 0);
          $line = $qty * $unit;
        @endphp
        <tr>
          <td>{{ $idx + 1 }}</td>
          <td>
            <div class="item-title">{{ $item['title'] ?? 'Orelli Coffee Capsules' }}</div>
            @if(!empty($item['variant']))
              <div class="item-sub">{{ $item['variant'] }}</div>
            @endif
            @if(!empty($item['isSub']))
              <span class="sub-pill">Auto-Refill Subscription</span>
            @endif
          </td>
          <td class="num">{{ $qty }}</td>
          <td class="num">{{ $inr($unit) }}</td>
          <td class="num" style="font-weight:700;">{{ $inr($line) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="totals-wrap">
    <div class="pay-box">
      <div class="box-label" style="margin-bottom:4px;">Notes &amp; Policy</div>
      <p style="margin:0;color:var(--mute);line-height:1.5;">
        All prices are inclusive of applicable GST. Nespresso&reg; compatible recyclable aluminium coffee capsules (100% Vegetarian).
        @if(!empty($order->notes))
          <br><strong>Order Note:</strong> {{ $order->notes }}
        @endif
      </p>
    </div>

    <div class="totals">
      <div class="total-row">
        <span class="muted" style="font-size:13px;">Subtotal</span>
        <strong>{{ $inr((int) $order->subtotal) }}</strong>
      </div>
      @if((int) $order->discount_amount > 0)
        <div class="total-row" style="color:var(--brand);">
          <span>Discount{{ $order->coupon_code ? ' (' . $order->coupon_code . ')' : '' }}</span>
          <strong>&minus;{{ $inr((int) $order->discount_amount) }}</strong>
        </div>
      @endif
      <div class="total-row">
        <span class="muted" style="font-size:13px;">Express Shipping</span>
        <strong>{{ (int) $order->shipping_fee === 0 ? 'FREE' : $inr((int) $order->shipping_fee) }}</strong>
      </div>
      <div class="total-row total-grand">
        <span>Grand Total</span>
        <span>{{ $inr((int) $order->total_amount) }}</span>
      </div>
    </div>
  </div>

  <div class="footer">
    This is a computer-generated invoice issued by {{ $companyLegal }} &middot; {{ $settings['canonical_url'] ?? 'https://orellicoffee.com/' }}
  </div>
</div>
</body>
</html>
