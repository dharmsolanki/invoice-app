{{-- DRAFT: deploy se pehle ek CA ya lawyer se padhwa lo. --}}
<x-legal-layout title="Terms of Service">
    @php
        $operator = config('legal.name');
        $email = config('legal.contact_email');
        $city = config('legal.city');
        $h2 = 'font-display text-lg font-semibold text-ink';
        $ul = 'list-disc space-y-1 pl-5';
    @endphp

    <p>
        These terms apply when you use {{ config('app.name') }}, run by {{ $operator }} ("we", "us"). By creating an
        account you agree to them and to our
        <a href="{{ route('privacy') }}" class="text-primary underline">Privacy Policy</a>. If you do not agree, please
        do not use the service.
    </p>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">1. What the service is</h2>
        <p>
            {{ config('app.name') }} is a tool to create invoices, share payment links and QR codes with your
            customers, and keep a record of payments you receive. It is a record-keeping tool. It is not an accounting,
            tax or legal service.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">2. Who can use it</h2>
        <ul class="{{ $ul }}">
            <li>You must be at least 18 and able to enter into a contract, and you use the service for your business.</li>
            <li>The information you give us must be true and kept up to date.</li>
            <li>You are responsible for your account and password. Tell us if you think someone else has used your
                account.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">3. Your invoices and tax duties</h2>
        <ul class="{{ $ul }}">
            <li>You are responsible for everything on your invoices: the details, amounts, GST rates, GSTIN and
                invoice numbers.</li>
            <li>You are responsible for following the tax and invoicing laws that apply to you. We do not check that
                your invoices meet those laws, and the numbering, GST fields and any text we show are not advice.
                Please ask your CA if you are unsure.</li>
            <li>Invoices are cancelled, not deleted, so the number series stays complete. A number you enter yourself
                is your responsibility, including keeping your series in order.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">4. Payments</h2>
        <ul class="{{ $ul }}">
            <li>We do not receive, hold, or send money. Customers pay you directly, by UPI, bank transfer, cash or
                cheque.</li>
            <li>We do not check with any bank or UPI app that a payment arrived. Payments appear in the app only
                because you record them. Always confirm in your own bank or UPI app before you mark something as
                paid.</li>
            <li>UPI and bank limits, fees and rules are set by banks and payment apps, not by us.</li>
            <li>The payment link for each invoice can be opened by anyone who has it. You decide who you share it
                with.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">5. Your data</h2>
        <ul class="{{ $ul }}">
            <li>Your data stays yours. You give us permission to store and process it only to run the service for you.</li>
            <li>You must have the right to enter the customer details you add.</li>
            <li>You can download your data (Profile, then "Export your data") and delete your account at any time.
                Deleting your account permanently erases your data, and we cannot bring it back.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">6. Acceptable use</h2>
        <p>Please do not:</p>
        <ul class="{{ $ul }}">
            <li>create false or misleading invoices, or use the service for fraud or anything illegal;</li>
            <li>try to get into other people's accounts or data, or to disturb or overload the service;</li>
            <li>use automated tools to create accounts or send large numbers of requests.</li>
        </ul>
        <p>We may suspend or close an account that breaks these rules.</p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">7. Availability and changes</h2>
        <p>
            We work to keep the service running, but we cannot promise it will always be available or free of errors.
            We may change or stop features. Because of this, download your data from time to time. We may update these
            terms. The date at the top shows the latest version, and continuing to use the service means you accept the
            change.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">8. Our responsibility</h2>
        <p>
            The service is provided "as is". As far as the law allows, we are not responsible for losses that come from
            how you use the service, mistakes in invoices or tax filings, payments that were not received, or the
            service being unavailable. Where the law does not allow us to exclude responsibility, our total
            responsibility to you is limited to the amount you paid us for the service in the previous 12 months.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">9. Ending your use</h2>
        <p>
            You can stop using the service and delete your account at any time. We may close an account that breaks
            these terms, after telling you where we reasonably can.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">10. Law and disputes</h2>
        <p>
            These terms are governed by the laws of India. Courts at {{ $city }} have jurisdiction over any dispute,
            subject to any rights you have by law.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="{{ $h2 }}">11. Contact</h2>
        <p>
            {{ $operator }},
            <a href="mailto:{{ $email }}" class="text-primary underline">{{ $email }}</a>.
        </p>
    </section>
</x-legal-layout>