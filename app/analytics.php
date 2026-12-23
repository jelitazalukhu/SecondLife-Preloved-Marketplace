<?php
// Analitik hanya dipanggil oleh halaman admin. Semua angka berasal dari database.
function analyticsDashboard(): void
{
    $days = getv('period') === '30' ? 30 : 7;
    $end = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
    $start = $end->modify('-'.($days-1).' days');
    $from = $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $until = $end->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $u = one("SELECT COUNT(*) total, COALESCE(SUM(status='active'),0) active, COALESCE(SUM(status='suspended'),0) suspended FROM users WHERE role='user'");
    $i = one("SELECT COALESCE(SUM(publication_status='active' AND sale_status='available'),0) available, COALESCE(SUM(sale_status='reserved'),0) reserved, COALESCE(SUM(sale_status='sold'),0) sold FROM items");
    $pending = (int)val("SELECT COUNT(*) FROM reports WHERE status='pending'");
    $held = (int)val("SELECT COUNT(*) FROM transactions WHERE status='reserved' AND held_at IS NOT NULL");
    $stats = [
        ['Total pengguna',$u['total'],'users','users','', 'Akun komunitas'],
        ['Pengguna aktif',$u['active'],'user-check','users','active','Dapat menggunakan sistem'],
        ['Ditangguhkan',$u['suspended'],'user-x','users','suspended','Akses dibatasi'],
        ['Barang tersedia',$i['available'],'package','items','available','Listing aktif'],
        ['Sedang dipesan',$i['reserved'],'clock','items','reserved','Reservasi berjalan'],
        ['Terjual',$i['sold'],'check-circle','items','sold','Barang selesai'],
        ['Laporan menunggu',$pending,'flag','reports','pending','Perlu ditinjau'],
        ['Reservasi ditahan',$held,'shield-alert','items','held','Perlu peninjauan'],
    ];
    echo '<div class="dash-intro"><div><p class="intro">Pantau aktivitas komunitas, transaksi, dan moderasi SecondLife.</p><small>Ringkasan keseluruhan · data aktual</small></div><span class="dash-date">'.ico('calendar').h($end->format('d/m/Y')).' WIB</span></div><div class="dashboard-kpis">';
    foreach ($stats as [$label,$n,$icon,$tab,$state,$desc]) {
        $filter = $state ? '&status='.$state : '';
        if ($tab === 'users') $filter .= '&community=1';
        // Barang tersedia menggunakan filter khusus agar sesuai dengan angka KPI.
        if ($label === 'Barang tersedia') $filter = '&status=available_active';
        echo '<a class="box kpi" href="'.h('?p=admin&tab='.$tab.$filter).'"><div class="kpi-top"><span class="kpi-icon">'.ico($icon).'</span>'.ico('arrow-up-right').'</div><small>'.h($label).'</small><strong>'.number_format((int)$n,0,',','.').'</strong><span class="kpi-note">'.h($desc).'</span></a>';
    }
    $series = [];
    for ($d=$start; $d <= $end; $d=$d->modify('+1 day')) $series[$d->format('Y-m-d')] = ['published'=>0,'completed'=>0];
    foreach (all("SELECT DATE(published_at + INTERVAL 7 HOUR) activity_date,COUNT(*) n FROM items WHERE published_at>=? AND published_at<? GROUP BY activity_date",$from,$until) as $r) if(isset($series[$r['activity_date']])) $series[$r['activity_date']]['published']=(int)$r['n'];
    foreach (all("SELECT DATE(completed_at + INTERVAL 7 HOUR) activity_date,COUNT(*) n FROM transactions WHERE status='completed' AND completed_at>=? AND completed_at<? GROUP BY activity_date",$from,$until) as $r) if(isset($series[$r['activity_date']])) $series[$r['activity_date']]['completed']=(int)$r['n'];
    $published = array_sum(array_column($series,'published')); $completed = array_sum(array_column($series,'completed'));
    $value = val("SELECT COALESCE(SUM(final_price),0) FROM transactions WHERE status='completed' AND completed_at>=? AND completed_at<?",$from,$until);
    echo '</div><div class="dash-section-heading"><div><h2>Aktivitas komunitas</h2><small>'.h($start->format('d/m/Y').' – '.$end->format('d/m/Y')).' · WIB</small></div><nav class="row" aria-label="Periode grafik">'.linkto('?p=admin&period=7','7 hari','', 'chip '.($days===7?'chosen':'')).linkto('?p=admin&period=30','30 hari','', 'chip '.($days===30?'chosen':'')).'</nav></div>';
    echo '<div class="dash-period"><div class="box"><small>Barang dipublikasikan</small><strong>'.$published.'</strong></div><div class="box"><small>Transaksi selesai</small><strong>'.$completed.'</strong></div><div class="box"><small>Nilai kesepakatan selesai</small><strong>'.h(rup($value)).'</strong><small>Bukan pendapatan platform</small></div></div>';
    echo '<section class="box trend-panel"><div class="between"><h3>Publikasi & penyelesaian</h3><div class="chart-legend"><span><i class="legend-pub"></i>Publikasi</span><span><i class="legend-done"></i>Selesai</span></div></div>';
    if (!$published && !$completed) echo blank('Belum ada aktivitas pada periode ini.','chart-no-axes-column');
    else {
        $max=1; foreach($series as $r) $max=max($max,$r['published'],$r['completed']);
        $step=max(1,(int)ceil($max/4)); $top=$step*4; $w=720; $left=42; $bottom=190; $height=150; $slot=($w-$left-12)/$days;
        echo '<div class="chart-scroll"><svg class="trend-svg" viewBox="0 0 720 225" role="img" aria-label="Grafik jumlah publikasi dan transaksi selesai per hari">';
        for($j=0;$j<=4;$j++){ $y=$bottom-$height*$j/4; echo '<line x1="42" x2="708" y1="'.$y.'" y2="'.$y.'" class="chart-grid"/><text x="32" y="'.($y+4).'" text-anchor="end">'.($step*$j).'</text>'; }
        $j=0; foreach($series as $day=>$r){ $x=$left+$j*$slot+$slot/2; $bw=min(18,$slot*.30); foreach(['published','completed'] as $k){$bh=$height*$r[$k]/$top; if($bh>0) echo '<rect class="bar-'.$k.'" x="'.($x+($k==='published'?-$bw-1:1)).'" y="'.($bottom-$bh).'" width="'.$bw.'" height="'.$bh.'" rx="2"><title>'.h($day.' · '.$k.': '.$r[$k]).'</title></rect>'; } if($days===7 || $j%5===0 || $j===$days-1) echo '<text x="'.$x.'" y="210" text-anchor="middle">'.h(substr($day,8,2).'/'.substr($day,5,2)).'</text>'; $j++; }
        echo '</svg></div>';
    }
    echo '<details class="chart-data"><summary>Lihat data harian</summary><div class="chart-data-scroll"><table><thead><tr><th>Tanggal</th><th>Publikasi</th><th>Selesai</th></tr></thead><tbody>'; foreach(array_reverse($series,true) as $day=>$r) echo '<tr><td data-label="Tanggal">'.h($day).'</td><td data-label="Publikasi">'.$r['published'].'</td><td data-label="Selesai">'.$r['completed'].'</td></tr>'; echo '</tbody></table></div></details></section>';
    $states=['pending_seller','reserved','completed','cancelled','rejected','withdrawn','closed'];
    $counts=array_column(all('SELECT status,COUNT(*) n FROM transactions GROUP BY status'),'n','status'); $total=array_sum($counts);
    echo '<div class="dash-panels"><section class="box stack"><h3>Status transaksi</h3><small>Seluruh periode · '.number_format($total,0,',','.').' permintaan/transaksi</small>';
    foreach($states as $state){$n=(int)($counts[$state]??0); echo '<div class="metric-bar"><div class="between">'.badge($state).'<b>'.$n.'</b></div><progress class="status-progress '.$state.'" max="'.max(1,$total).'" value="'.$n.'" aria-label="'.h(ST[$state]).'"></progress></div>';}
    echo '<p class="dash-footnote">Nilai seluruh transaksi selesai: <b>'.h(rup(val("SELECT COALESCE(SUM(final_price),0) FROM transactions WHERE status='completed'"))).'</b></p></section><section class="box stack"><h3>Kategori paling banyak tersedia</h3><small>Listing aktif · maksimal 6 kategori</small>';
    $cats=all("SELECT c.name,COUNT(*) n FROM items i JOIN categories c ON c.id=i.category_id WHERE i.publication_status='active' AND i.sale_status='available' GROUP BY c.id,c.name ORDER BY n DESC,c.name LIMIT 6");
    if(!$cats) echo blank('Belum ada listing tersedia.','package-open');
    foreach($cats as $c) echo '<div class="metric-bar"><div class="between"><span>'.h($c['name']).'</span><b>'.(int)$c['n'].'</b></div><progress max="'.max(1,(int)$i['available']).'" value="'.(int)$c['n'].'" aria-label="'.h($c['name']).'"></progress></div>';
    echo linkto('?p=admin&tab=categories','Kelola kategori','arrow-right','text').'</section></div><section class="box stack dash-reports"><div class="between"><div><h3>Antrean moderasi</h3><small>Laporan terbaru yang masih menunggu</small></div>'.linkto('?p=admin&tab=reports&status=pending','Lihat laporan','arrow-right','btn soft').'</div>';
    $reports=all("SELECT r.id,r.reason,r.created_at,COALESCE(i.name,u.display_name) target FROM reports r LEFT JOIN items i ON i.id=r.item_id LEFT JOIN users u ON u.id=r.user_id WHERE r.status='pending' ORDER BY r.id DESC LIMIT 5");
    if(!$reports) echo blank('Tidak ada laporan menunggu.','check-circle');
    foreach($reports as $r) echo '<div class="dash-report"><span class="kpi-icon">'.ico('flag').'</span><div class="grow"><b>'.h($r['target']).'</b><small>'.h(WHY[$r['reason']]??$r['reason']).' · '.h(dt($r['created_at'])).'</small></div>'.linkto('?p=admin&tab=reports&q='.$r['id'],'Tinjau','','btn soft').'</div>';
    echo '</section>';
}
