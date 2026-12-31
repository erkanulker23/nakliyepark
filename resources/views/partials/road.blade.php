{{-- Şehir silueti önünde ilerleyen kamyon --}}
<div class="np-road {{ $class ?? '' }}" aria-hidden="true">
    <svg class="np-skyline" viewBox="0 0 1440 150" preserveAspectRatio="xMidYMax slice" fill="currentColor">
        <path opacity=".45" d="M0 150V96h52V70h64v80zM150 150V84l44-34 44 34v66zM262 150V58h70v92zM350 150V100h90v50zM470 150V78l50-38 50 38v72zM600 150V44h58v106zM676 150V92h84v58zM790 150V66h62v84zM880 150V88l46-36 46 36v62zM1000 150V52h74v98zM1092 150V104h78v46zM1200 150V74l48-36 48 36v76zM1320 150V60h64v90zM1400 150V98h40v52z"/>
        <path d="M60 150v-40l34-26 34 26v40zM210 150V96h46v54zM300 150v-34h70v34zM410 150v-46l36-28 36 28v46zM560 150V88h44v62zM720 150v-42l34-26 34 26v42zM840 150v-52h56v52zM980 150v-34h66v34zM1130 150v-44l36-28 36 28v44zM1270 150V90h48v60z"/>
    </svg>
    <div class="np-tarmac"></div>
    <div class="np-drive">@include('partials.art', ['name' => 'kamyon-yan', 'class' => 'w-56 sm:w-72'])</div>
</div>
