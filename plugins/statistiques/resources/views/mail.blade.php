@extends('emails.layout')
@section('title', 'Bilan des statistiques')
@section('content')
    @php $cell = 'padding:6px 0;border-bottom:1px solid #eee;'; @endphp
    <p>Période {{ $report->period->label() }}.</p>
    <p style="font-size:15px;">
        <strong>{{ $report->total }}</strong> réservation{{ $report->total > 1 ? 's' : '' }},
        <strong>{{ $report->people }}</strong> {{ $report->people > 1 ? \App\Support\Customization::userTermPlural() : \App\Support\Customization::userTerm() }}
        différent{{ $report->people > 1 ? 's' : '' }}, {{ $report->cancellations }} annulation{{ $report->cancellations > 1 ? 's' : '' }}.
        @if($trend !== null)
            <br>{{ $trend > 0 ? '+' : '' }}{{ $trend }} % par rapport à la période précédente de même durée ({{ $previousTotal }}).
        @endif
    </p>
    @if($report->total > 0)
        <h3 style="font-size:15px;margin:18px 0 6px;">Par ressource</h3>
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            @foreach(array_slice($report->byResource, 0, 5, true) as $name => $count)
                <tr><td style="{{ $cell }}">{{ $name }}</td><td style="{{ $cell }}text-align:right;">{{ $count }}</td></tr>
            @endforeach
        </table>
        <h3 style="font-size:15px;margin:18px 0 6px;">Par jour</h3>
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            @foreach(array_filter($report->byWeekday) as $day => $count)
                <tr><td style="{{ $cell }}">{{ $day }}</td><td style="{{ $cell }}text-align:right;">{{ $count }}</td></tr>
            @endforeach
        </table>
    @endif
    @include('emails._button', ['url' => route('admin.plugin.statistiques.index', $report->period->query()), 'label' => 'Voir les statistiques'])
    <p style="font-size:13px;color:#6b7280;">Vous recevez ce bilan car votre rôle a la permission « Recevoir le bilan par e-mail ».
        Vous pouvez le désactiver dans <a href="{{ route('profile.edit') }}" style="color:#6b7280;">Mon profil &gt; E-mails</a>.</p>
@endsection
