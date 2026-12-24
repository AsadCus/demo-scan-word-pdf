<x-layout title="Turn a biodata form into a clean record">
    <div class="intro">
        <div>
            <h1>Turn a biodata form into a clean record</h1>
            <p>Employment agencies receive worker biodata as Word files, spreadsheets, PDFs and scans. This demo reads the form, finds each answer and saves it as a record, so nobody has to type it again.</p>
            <div class="actions">
                <form method="post" action="{{ route('guest') }}">@csrf <button class="button">Try the demo</button></form>
                <a class="button quiet" href="{{ route('login') }}">Sign in</a>
            </div>
            <p class="note">No account needed. Other visitors cannot see what you upload, and it is deleted after 24 hours.</p>
        </div>
        <div class="example" role="img" aria-label="Lines from a form, and the same answers as a record">
            <div class="paper form">
                <p><b>1. Name:</b> <span>DEWI CONTOH</span></p>
                <p><b>2. Date of birth:</b> <span>14/02/1994</span> <b>Age:</b> <span>32 YO</span></p>
                <p><b>4. Height &amp; weight:</b> <span>156 cm 52 kg</span></p>
                <p><b>Asthma</b> <span>☐ ☒</span></p>
            </div>
            <dl class="paper fields">
                <div><dt>Name</dt><dd>Dewi Contoh</dd></div>
                <div><dt>Age</dt><dd>32</dd></div>
                <div><dt>Height, weight</dt><dd>156 cm, 52 kg</dd></div>
                <div><dt>Asthma</dt><dd>No</dd></div>
            </dl>
        </div>
    </div>
</x-layout>
