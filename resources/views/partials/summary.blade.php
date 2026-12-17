<div class="overview panel">
    <div class="pemasukan">
        <span><svg class="icon"><use href="#i-ArrowDownLeft"/></svg>Pemasukan</span>
        <strong class="sum">Rp {{ number_format($in, 0, ',', '.') }}</strong>
    </div>
    <div class="pengeluaran">
        <span><svg class="icon"><use href="#i-ArrowUpRight"/></svg>Pengeluaran</span>
        <strong class="sum">Rp {{ number_format($out, 0, ',', '.') }}</strong>
    </div>
    <div>
        <span><svg class="icon"><use href="#i-Wallet"/></svg>Selisih kas</span>
        <strong>Rp {{ number_format($in - $out, 0, ',', '.') }}</strong>
    </div>
</div>
