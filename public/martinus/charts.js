(() => {
    'use strict';
    const $ = selector => document.querySelector(selector);
    const {charts,composition} = JSON.parse($('#chart-data').textContent);
    const labels = ['pemasukan','pengeluaran'];
    const colors = ['#198468','#d16c42'];
    const palette = ['#802c40','#c66c51','#e6ac58','#e6d9c9'];
    const fmt = (n,digits = 0) => n.toLocaleString('id-ID',{ maximumFractionDigits: digits });
    const rp = n => 'Rp ' + fmt(n);
    const compact = n => {
        for (const [value,unit] of [[1e12,' T'],[1e9,' M'],[1e6,' jt'],[1e3,' rb']]) {
            if (n >= value) return fmt(n/value,2) + unit;
        }
        return fmt(n);
    };
    function node(tag,attrs,parent,text) {
        const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
        for(const [k,v] of Object.entries(attrs)) el.setAttribute(k,v);
        if (text !== undefined) el.textContent = text;
        parent.append(el);
        return el;
    }
    function span(text,cls = '') {
        const s=document.createElement('span');
        if(cls) s.className=cls;
        s.textContent=text;
        return s;
    }
    // Scale long amounts before allowing a line break in a narrow card.
    const fitMoney=()=>{
        document.querySelectorAll('.metric .amount').forEach(el=>{
            el.style.fontSize='';
            el.style.whiteSpace='nowrap';
            const size=parseFloat(getComputedStyle(el).fontSize);
            const free=el.parentElement.clientWidth-2*parseFloat(getComputedStyle(el.parentElement).paddingLeft);
            if(el.scrollWidth>free)el.style.fontSize=Math.max(14,Math.floor(size*free/el.scrollWidth))+'px';
            el.style.whiteSpace='';
        });
    };
    const sizes=new ResizeObserver(fitMoney);
    document.querySelectorAll('.metric').forEach(el=>sizes.observe(el));
    if(document.fonts)document.fonts.ready.then(fitMoney);

    // Monotone cubic interpolation keeps local extrema at observed values.
    function curve(points) {
        let path='M'+points[0].join(',');
        const delta=points.slice(1).map((p,i)=>p[1]-points[i][1]);
        const tangent=points.map((_,i)=>{
            if(!i) return delta[0];
            if(i===delta.length) return delta[i-1];
            const a=delta[i-1], b=delta[i];
            return a*b>0 ? 2*a*b/(a+b) : 0;
        });
        for(let i=1;i<points.length;i++) {
            const [x,y]=points[i-1], [u,v]=points[i], step=(u-x)/3;
            path+=' C'+[x+step,y+tangent[i-1]/3,u-step,v-tangent[i]/3,u,v].join(' ');
        }
        return path;
    }
    function series(svg,pts,base,c,id,small) {
        const grad=node('linearGradient',{id,x1:0,x2:0,y1:0,y2:1},svg);
        node('stop',{offset:0,'stop-color':c,'stop-opacity':small ? .18 : .15},grad);
        node('stop',{offset:1,'stop-color':c,'stop-opacity':0},grad);
        const d=curve(pts);
        node('path',{d:d+' L'+pts.at(-1)[0]+','+base+' L'+pts[0][0]+','+base+' Z',fill:'url(#'+id+')'},svg);
        node('path',{d,stroke:c,fill:'none','stroke-width':small ? 1.8 : 2.7,'stroke-linecap':'round','stroke-linejoin':'round'},svg);
    }
    document.querySelectorAll('[data-spark]').forEach((svg,i)=>{
        const values=charts.bulanan[svg.dataset.spark];
        const min=Math.min(...values), max=Math.max(...values);
        if(!max) return;
        svg.setAttribute('viewBox','0 0 104 36');
        const pts=values.map((v,j)=>[2+100*j/(values.length-1),max===min?18:29-(v-min)*25/(max-min)]);
        series(svg,pts,36,colors[i],'spark'+i,true);
    });

    const plot=$('#plot'), svg=$('#flow-chart'), hint=$('.plot-hint');
    const tabs=[...document.querySelectorAll('[data-period]')];
    let period=$('[data-period][aria-current]').dataset.period;
    let masked=false;
    function draw() {
        const d=charts[period];
        $('#chart-range').textContent=d.range;
        const width=plot.clientWidth, height=plot.clientHeight;
        if(!width || !height) return;
        const max=Math.max(...d.pemasukan,...d.pengeluaran);
        const empty=$('.plot-empty');
        empty.hidden=!!max;
        hint.hidden=true;
        svg.replaceChildren();
        if(!max) return;
        const raw=max/4, exp=10**Math.floor(Math.log10(raw));
        const step=([1,1.25,1.5,2,2.5,3,4,5,6,7.5,8,10].find(x=>x*exp>=raw)||10)*exp;
        const ceiling=step*4;
        const compactView=width<480;
        const left=masked?8:compactView?53:76, right=width-(compactView?14:18);
        const top=12, bottom=height-31;
        const dx=(right-left)/(d.labels.length-1);
        const x=i=>left+i*dx, y=v=>bottom-v/ceiling*(bottom-top);
        svg.setAttribute('viewBox','0 0 '+width+' '+height);
        svg.setAttribute('aria-label','Arus kas '+d.range);
        for(let i=0;i<=4;i++) {
            let pos=y(step*i);
            node('line',{x1:left,y1:pos,x2:right,y2:pos,stroke:'#e7e5e2','stroke-dasharray':i?'4 4':'none'},svg);
            if(!masked)node('text',{x:left-11,y:pos+4,'text-anchor':'end'},svg,(compactView||!i?'':'Rp ')+compact(step*i));
        }
        d.labels.forEach((s,i)=>{
            if ((dx<31 && d.labels.length>8 && i%2) || (dx<44 && period==='mingguan' && i%2)) return;
            node('text',{x:x(i),y:height-5,'text-anchor':'middle'},svg,s);
        });
        const sets=labels.map((key,i)=>{
            const pts=d[key].map((v,j)=>[x(j),y(v)]);
            series(svg,pts,bottom,colors[i],'flow'+i,false);
            return pts;
        });
        const hover=node('g',{visibility:'hidden','pointer-events':'none'},svg);
        const rule=node('line',{y1:top,y2:bottom,stroke:'#9c9590','stroke-dasharray':'4 3'},hover);
        const marks=colors.map(fill=>node('circle',{fill,r:5,stroke:'white','stroke-width':2},hover));
        d.labels.forEach((s,i)=>{
            const text=masked?s:s+', pemasukan '+rp(d.pemasukan[i])+', pengeluaran '+rp(d.pengeluaran[i]);
            const target=node('rect',{x:x(i)-dx/2,y:0,width:dx,height:bottom+12,fill:'transparent',tabindex:0,role:'img','aria-label':text},svg);
            const show=()=>{
                hover.setAttribute('visibility','visible');
                rule.setAttribute('x1',x(i)); rule.setAttribute('x2',x(i));
                marks.forEach((el,j)=>{el.setAttribute('cx',x(i)); el.setAttribute('cy',sets[j][i][1]);});
                if(masked)return;
                hint.replaceChildren(span(s+(period==='bulanan'?' '+d.range:''),'hint-title'));
                labels.forEach(key=>{
                    const row=span('',key);
                    row.append(span(key),span(rp(d[key][i])));
                    hint.append(row);
                });
                hint.hidden=false;
                hint.style.left=Math.min(width-hint.offsetWidth,Math.max(0,x(i)+(x(i)>width/2?-hint.offsetWidth-13:13)))+'px';
                hint.style.top=Math.max(0,Math.min(bottom-hint.offsetHeight,sets[0][i][1]-35))+'px';
            };
            const hide=()=>{hover.setAttribute('visibility','hidden'); hint.hidden=true;};
            ['pointerenter','pointerdown','focus'].forEach(key=>target.addEventListener(key,show));
            ['pointerleave','blur'].forEach(key=>target.addEventListener(key,hide));
            target.addEventListener('keydown',e=>{if(e.key==='Escape')hide()});
        });
    }
    function change(p) {
        period=p;
        tabs.forEach(el=>{if(el.dataset.period===p)el.setAttribute('aria-current','true');else el.removeAttribute('aria-current')});
        draw();
    }
    tabs.forEach(el=>el.addEventListener('click',e=>{
        if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
        e.preventDefault();
        const url=new URL(location.href);
        url.searchParams.set('period',el.dataset.period);
        history.pushState({},'',url);
        change(el.dataset.period);
    }));
    window.addEventListener('popstate',()=>{
        const p=new URLSearchParams(location.search).get('period');
        change(Object.hasOwn(charts,p)?p:'bulanan');
    });
    new ResizeObserver(draw).observe(plot);
    if(document.fonts)document.fonts.ready.then(draw);

    function breakdown() {
        const key=$('#chart-type').value, data=composition[key];
        const root=$('#legend'), ring=$('#ring'), list=$('#composition-list');
        const sum=rows=>rows.reduce((s,r)=>s+r.amount,0);
        const total=sum(data);
        $('#ring-total').textContent='Rp '+compact(total);
        $('#composition-heading').textContent='Rincian '+key;
        list.replaceChildren(); root.replaceChildren(); ring.replaceChildren();
        const items=data.length>4?[...data.slice(0,3),{name:'Lainnya',amount:sum(data.slice(3))}]:data;
        const circle={cx:80,cy:80,r:67,fill:'none','stroke-width':22,pathLength:100,transform:'rotate(-90 80 80)'};
        if(!items.length) {
            node('circle',{...circle,stroke:'#eeeae6'},ring);
            root.append(span('Belum ada '+key+'.','muted'));
        }
        let offset=0;
        items.forEach(({name,amount},i)=>{
            const pct=amount/total*100;
            const gap=items.length>1?Math.min(pct/4,.58):0;
            node('circle',{...circle,stroke:palette[i],'stroke-dasharray':(pct-gap)+' '+(100-pct+gap),'stroke-dashoffset':-offset-gap/2},ring);
            offset+=pct;
            const row=span('','legend-row'), swatch=span('','swatch');
            swatch.style.background=palette[i];
            row.append(swatch,span(name,'legend-name'),span((pct<.1?'<0,1':fmt(pct,1))+'%'));
            root.append(row);
        });
        [...data,{name:'Total',amount:total}].forEach(({name,amount})=>{
            const row=document.createElement('div');
            row.className='detail-line';
            row.append(span(name),span(masked?'••••••':rp(amount)));
            list.append(row);
        });
    }
    $('#chart-type').addEventListener('change',breakdown);
    const conceal=$('#hide-amounts');
    function hide(on) {
        masked=on;
        document.body.classList.toggle('obscured',on);
        conceal.title=on?'Tampilkan nominal':'Sembunyikan nominal';
        conceal.setAttribute('aria-label',conceal.title);
        conceal.setAttribute('aria-pressed',String(on));
        conceal.querySelector('use').setAttribute('href',on?'#i-EyeOff':'#i-Eye');
        document.querySelectorAll('[data-money]').forEach(el=>el.setAttribute('aria-hidden',String(on)));
        breakdown(); draw();
    }
    conceal.addEventListener('click',()=>{
        hide(!masked);
        try { sessionStorage.setItem('kas-hidden',String(masked)); } catch {}
    });
    let initial=false;
    try { initial=sessionStorage.getItem('kas-hidden')==='true'; } catch {}
    hide(initial);
})();
