{{-- DRAFT: deploy se pehle ek CA ya lawyer se padhwa lo. --}}
<x-legal-layout title="Privacy Policy">
    @php
        $operator = config('legal.name');
        $email = config('legal.contact_email');
        $officer = config('legal.grievance_officer') ?: $operator;
        $h2 = 'font-display text-lg font-semibold text-ink';
        $ul = 'list-disc space-y-1 pl-5';
    @endphp

    <p>
        This policy explains what information {{ config('app.name') }} collects, why, and what you can do about it.
        {{ config('app.name') }} is run by {{ $operator }} ("we", "us"). By creating an account you agree to this
        policy and to our <a href="{{ route('terms') }}" class="text-primary underline">Terms of Service</a>.
    </p>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">1. What we collect</h2>
        <ul class="{{ $ul }}">
            <li><strong>Your account:</strong> name, email address and password. The password is stored only in a
                scrambled (hashed) form, we cannot read it.</li>
            <li><strong>Your business profile:</strong> business name, address, GSTIN, phone, email, UPI ID and bank
                details (bank name, account holder, account number, IFSC).</li>
            <li><strong>Your customers:</strong> the name, phone, email, GSTIN and address you enter for each customer.</li>
            <li><strong>Your invoices and payments:</strong> items, amounts, dates, notes, payment methods and
                references (for example UTR or cheque numbers).</li>
            <li><strong>Records of your consent:</strong> the time you accepted our Terms, and the time and IP address
                when you accepted the declaration before creating invoices.</li>
            <li><strong>Technical data:</strong> IP address, browser details and the cookies needed to keep you logged
                in and to protect forms. We do not use advertising or analytics cookies.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">2. Your customers' data</h2>
        <p>
            You decide which customer details to enter and why. We store and process them only to run the service for
            you. You are responsible for having the right to enter your customers' details and for using them lawfully.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">3. How we use it</h2>
        <ul class="{{ $ul }}">
            <li>To provide the service: invoices, payment records, payment links, QR codes, exports.</li>
            <li>To send you emails about your account, such as email verification and password reset.</li>
            <li>To keep the service secure and to prevent misuse.</li>
        </ul>
        <p>We do not sell your data, and we do not show advertisements.</p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">4. Who can see your information</h2>
        <ul class="{{ $ul }}">
            <li><strong>Anyone with a payment link.</strong> Each invoice has a private link for your customer. Whoever
                holds the link can see the invoice details on that page, including the amount due and the UPI ID or
                bank details you added. Share the link only with the person who should pay.</li>
            <li><strong>Our service providers,</strong> only as needed to run the service: our hosting provider, and our
                email provider (for account emails).</li>
            <li><strong>Bank lookup:</strong> when you record a cheque payment, the IFSC you type is sent to a public
                IFSC lookup service (Razorpay's) to find the bank name. No other detail is sent.</li>
            <li><strong>Fonts:</strong> pages load fonts from Google Fonts, so Google can see your IP address when a
                page opens.</li>
            <li><strong>Authorities,</strong> if the law requires us to share information.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">5. How long we keep it</h2>
        <p>
            We keep your data while your account is open. When you delete your account, your profile, customers,
            invoices and payments are erased from the live system at once. Copies in our backups are overwritten within
            about {{ config('legal.backup_days') }} days. We may keep limited records where the law requires it.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">6. Your choices</h2>
        <ul class="{{ $ul }}">
            <li><strong>See and download your data:</strong> Profile, then "Export your data" (CSV files for Excel).</li>
            <li><strong>Correct it:</strong> edit your profile, customers and invoices in the app.</li>
            <li><strong>Delete it:</strong> Profile, then "Delete Account".</li>
            <li>For anything else, write to us at the email address below.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">7. Security</h2>
        <p>
            We use reasonable safeguards: hashed passwords, encrypted connections (HTTPS), limits on login attempts and
            access only to your own data. No system is completely secure, so please use a strong password and keep it
            private.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">8. Children</h2>
        <p>{{ config('app.name') }} is for businesses and is not meant for anyone under 18.</p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">9. Changes</h2>
        <p>
            We may update this policy. The date at the top shows when it last changed. If a change is significant we
            will tell you in the app or by email.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">10. Contact and complaints</h2>
        <p>
            Questions or complaints about your data: {{ $officer }}, {{ $operator }},
            <a href="mailto:{{ $email }}" class="text-primary underline">{{ $email }}</a>.
        </p>
    </section>
</x-legal-layout>