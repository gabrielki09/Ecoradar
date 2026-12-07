<x-mail::message>
# Coleta confirmada

Olá, {{ $name }}!

Sua coleta foi agendada para **{{ $data }}**, das **<!--{{ $inicio }}-->** às **<!--{{ $fim }}-->**.

<x-mail::button :url="$url">
Ver agendamento
</x-mail::button>

Equipe EcoRadar
</x-mail::message>