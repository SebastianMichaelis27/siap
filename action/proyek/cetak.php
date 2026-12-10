<?php

 include("../bjksadkhrej121lkjkjk.php");

 $lokasi_folder = "../export/";
 if(!is_dir($lokasi_folder))
  { mkdir($lokasi_folder, 0755);
  }
 $lokasi_folder .= $username."/";
 $lokasi_folder .= "proyek/";
 if(!is_dir($lokasi_folder))
  { mkdir($lokasi_folder, 0755);
  }
 deleteDirectory($lokasi_folder);
 if(!is_dir($lokasi_folder))
  { mkdir($lokasi_folder, 0755);
  }

 $execute = $koneksi->prepare("select * from perusahaan");
 $execute->execute();
 $result = $execute->get_result();
 $dataPerusahaan = $result->fetch_assoc();
 $nama_perusahaan = $dataPerusahaan['nama_perusahaan'] ?? '';

 $filter_barang = "";

 $id = intval($_POST['id']);

 $execute = $koneksi->prepare("select * from proyek_invoice where id = ?");
 $execute->bind_param("i", $id);
 $execute->execute();
 $result = $execute->get_result();
 $dataProyekInvoice = $result->fetch_assoc();
 $proyek_id = $dataProyekInvoice['proyek_id'];

 $execute = $koneksi->prepare("select lpad(proyek.nomor, if(3 > length(proyek.nomor), 3, length(proyek.nomor)), '0') as nomor, proyek.kode, to_roman(month(tanggal)) as bulan, proyek.tahun, proyek.customer_id, proyek.total, proyek.nama_customer, proyek.alamat_customer, proyek.kabupaten_kota_customer, proyek.provinsi_customer, proyek.nomor_po, proyek.dibayar from proyek where id = ?");
 $execute->bind_param("i", $proyek_id);
 $execute->execute();
 $result = $execute->get_result();
 $dataProyek = $result->fetch_assoc();

 $customer_id = $dataProyek['customer_id'] ?? null;
 $tanggal = $dataProyekInvoice['tanggal'] ?? null;
 $nomor_invoice = $dataProyek['nomor'].".".$dataProyekInvoice['nomor']."/".$dataProyek['kode']."/INV-MIE/".$dataProyek['bulan']."/".$dataProyek['tahun'];
 $total_keseluruhan = $dataProyek['total'];
 $terbilang = terbilang($dataProyekInvoice['tagihan'] * 1) ?? null;

 $execute = $koneksi->prepare("select ifnull(sum(ifnull(nominal, 0)), 0) as dibayar from proyek_pembayaran where proyek_id = ? and tanggal < ?");
 $execute->bind_param("is", $proyek_id, $tanggal);
 $execute->execute();
 $result = $execute->get_result();
 $dataProyekPembayaran = $result->fetch_assoc();
 $dibayar = $dataProyekPembayaran['dibayar'] ?? null;

 $bank_id = $dataProyekInvoice['bank_id'] ?? null;
 $execute = $koneksi->prepare("select * from bank where id = ?");
 $execute->bind_param("i", $bank_id);
 $execute->execute();
 $result = $execute->get_result();
 $dataBank = $result->fetch_assoc();
 
 $execute = $koneksi->prepare("select * from proyek_detail where proyek_id = ?");
 $execute->bind_param("i", $proyek_id);
 $execute->execute();
 $result = $execute->get_result();
 $dataProyekDetail = $result->fetch_all(MYSQLI_ASSOC);

 $kelompok = array();
 for($i=0; $i<count($dataProyekDetail); $i++)
  { $index = array_search($dataProyekDetail[$i]['no_kelompok'], array_column($kelompok, 'no_kelompok'));
    if(strval($index) == "")
     { array_push($kelompok, array(
        "no_kelompok" => $dataProyekDetail[$i]['no_kelompok'],
        "nama_kelompok" => $dataProyekDetail[$i]['nama_kelompok'],
        "detail" => array(),
       ));
       $index = count($kelompok) - 1;
     }
    array_push($kelompok[$index]['detail'], array(
     "id" => $dataProyekDetail[$i]['id'],
     "proyek_id" => $dataProyekDetail[$i]['proyek_id'],
     "uraian" => $dataProyekDetail[$i]['uraian'],
     "jumlah" => $dataProyekDetail[$i]['jumlah'],
     "satuan" => $dataProyekDetail[$i]['satuan'],
     "harga" => $dataProyekDetail[$i]['harga'],
     "total" => $dataProyekDetail[$i]['total'],
    ));
  }

 $catatan_penawaran_id = $dataProyekInvoice['catatan_penawaran_id'] ?? "";
 $execute = $koneksi->prepare("select * from catatan_penawaran where id = ?");
 $execute->bind_param("i", $catatan_penawaran_id);
 $execute->execute();
 $result = $execute->get_result();
 $dataCatatan = $result->fetch_assoc();
 $dataProyek['catatan'] = isset($dataCatatan['catatan']) && $dataCatatan['catatan'] !== "" ? json_decode($dataCatatan['catatan'], true) : array();

 $list = "";
 $total = 0;
 $diskon = 0;
 for($i=0; $i<count($kelompok); $i++)
  { if(isset($kelompok[$i]['nama_kelompok']) && $kelompok[$i]['nama_kelompok'] !== "")
     { $list .= "<tr>
                  <th colspan='6' style='border:1px solid black; padding:5px;'>".angkaKeRomawi($kelompok[$i]['no_kelompok']).". ".$kelompok[$i]['nama_kelompok']."</th>
                 </tr>";
     }
    for($j=0; $j<count($kelompok[$i]['detail']); $j++)
     { $list .= "<tr>
                  <td style='border:1px solid black; padding:5px; text-align:right;'>".($j + 1)."</td>
                  <td style='border:1px solid black; padding:5px;'>".$kelompok[$i]['detail'][$j]['uraian']."</td>
                  <td style='border:1px solid black; padding:5px; text-align:right;'>".formatAngka($kelompok[$i]['detail'][$j]['jumlah'])."</td>
                  <td style='border:1px solid black; padding:5px;'>".$kelompok[$i]['detail'][$j]['satuan']."</td>
                  <td style='border:1px solid black; padding:5px; text-align:right;'>Rp".formatAngka($kelompok[$i]['detail'][$j]['harga'])."</td>
                  <td style='border:1px solid black; padding:5px; text-align:right;'>Rp".formatAngka($kelompok[$i]['detail'][$j]['total'])."</td>
                 </tr>";
       $total += $kelompok[$i]['detail'][$j]['total'] * 1;
     }
  }

 $customer = "";
 $address = "";
 $no_telp = array();
 $no_wa = array();
 $email = array();
 $query = "select * from customer where id = '".intval($customer_id)."'";
 $execute = mysqli_query($koneksi, $query);
 while($row = mysqli_fetch_array($execute))
  { $customer = $row['nama'];
    $address = $row['alamat'];
    if(isset($row['no_telp']) && $row['no_telp'] !== "")
     { $no_telp = json_decode($row['no_telp'], true);
     }
    if(isset($row['no_wa']) && $row['no_wa'] !== "")
     { $no_wa = json_decode($row['no_wa'], true);
     }
    if(isset($row['email']) && $row['email'] !== "")
     { $email = json_decode($row['email'], true);
     }
  }
 $contact = "";
 foreach($no_telp as $key => $value)
  { if($contact !== "")
     { $contact .= ", ";
     }
    $contact .= $value['no_telp'];
  }
 $whatsapp = "";
 foreach($no_wa as $key => $value)
  { if($whatsapp !== "")
     { $whatsapp .= ", ";
     }
    $whatsapp .= $value['no_wa'];
  }
 $e_mail = "";
 foreach($email as $key => $value)
  { if($e_mail !== "")
     { $e_mail .= ", ";
     }
    $e_mail .= $value['email'];
  }

 $tanda_tangan_id = $dataProyekInvoice['tanda_tangan_id'] ?? null;
 $execute = $koneksi->prepare("select * from tanda_tangan where id = ?");
 $execute->bind_param("i", $tanda_tangan_id);
 $execute->execute();
 $result = $execute->get_result();
 $dataTandaTangan = $result->fetch_assoc();
 $tanda_tangan = "";
 if(isset($dataTandaTangan['file_ttd']) && $dataTandaTangan['file_ttd'] !== "" && file_exists("../../gambar/tanda-tangan/".$dataTandaTangan['file_ttd']))
  { $tanda_tangan = "<img src='../../gambar/tanda-tangan/".$dataTandaTangan['file_ttd']."' style='height:80px;'>";
  }
 else
  { $tanda_tangan = "<br><br><br><br><br>";
  }

 $list_catatan = "";
 for($i=0; $i<count($dataProyek['catatan']); $i++)
  { $list_catatan .= "<tr>
                       <td style='padding-right:5px; font-size:14px;'>-</td>
                       <td style='font-size:14px;'>".$dataProyek['catatan'][$i]."</td>
                      </tr>";
  }
 if($list_catatan !== "")
  { $list_catatan = "<b style='font-size:14px;'>Catatan :</b><br><table border='0' cellpadding='0' cellspacing='0'>".$list_catatan."</table>";
  }

 $telah_dibayar = "";
 if($dibayar > 0)
  { $telah_dibayar = "<tr>
                       <th style='border:1px solid black; padding:5px; text-align:left;' colspan='5'>TELAH DIBAYAR</th>
                       <th style='border:1px solid black; padding:5px; text-align:right;'>Rp".formatAngka($dibayar)."</th>
                      </tr>";
  }

 $alamat_customer = $dataProyek['alamat_customer'];
 if(isset($dataProyek['kabupaten_kota_customer']) && $dataProyek['kabupaten_kota_customer'] !== "")
  { $alamat_customer .= "<br>".$dataProyek['kabupaten_kota_customer'];
    if(isset($dataProyek['provinsi_customer']) && $dataProyek['provinsi_customer'] !== "")
     { $alamat_customer .= " - ".$dataProyek['provinsi_customer'];
     }
  }
 else
  { if(isset($dataProyek['provinsi_customer']) && $dataProyek['provinsi_customer'] !== "")
     { $alamat_customer .= "<br>".$dataProyek['provinsi_customer'];
     }
  }

 $html = "<div style='font-size:14px; padding:0px 2cm;'>
           <div style='text-align:center;'>
            <b style='font-size:16px; border-bottom:1px solid black;'>PROFORMA INVOICE</b>
            <div>".$nomor_invoice."</div>
           </div>
           <br><br>
           <table style='width:100%;'>
            <tr>
             <td style='width:50%; text-align:left; vertical-align:top;'>
              <b>Kepada :</b>
              <table>
               <tr>
                <td style='padding-left:20px; padding-top:10px; vertical-align:top;'>
                 <b>".$dataProyek['nama_customer']."</b><br>
                 ".$alamat_customer."
                </td>
               </tr>
              </table>
             </td>
             <td style='width:50%; text-align:right; vertical-align:top;'>
              <table>
               <tr>
                <th style='text-align:left;'>Tanggal</th>
                <td style='text-align:left;'>:</td>
                <td style='text-align:left;'>".sebutkan_tanggal($dataProyekInvoice['tanggal'])."</td>
               </tr>
               <tr>
                <th style='text-align:left;'>Nomor PO</th>
                <td style='text-align:left;'>:</td>
                <td style='text-align:left;'>".$dataProyek['nomor_po']."</td>
               </tr>
              </table>
             </td>
            </tr>
           </table>
           
           <table style='border-collapse:collapse; margin-top:10px; margin-bottom:10px; width:100%; font-size:14px;'>
            <thead>
             <tr>
              <th style='border:1px solid black; padding:5px; width:50px;'>NO.</th>
              <th style='border:1px solid black; padding:5px; text-align:left;'>URAIAN PEKERJAAN</th>
              <th style='border:1px solid black; padding:5px; width:50px;'>QTY</th>
              <th style='border:1px solid black; padding:5px; width:90px;'>SATUAN</th>
              <th style='border:1px solid black; padding:5px; width:110px;'>HARGA</th>
              <th style='border:1px solid black; padding:5px; width:110px;'>TOTAL</th>
             </tr>
            </thead>
            <tbody>
             ".$list."
             <tr>
              <th style='border:1px solid black; padding:5px; text-align:left;' colspan='5'>TOTAL</th>
              <th style='border:1px solid black; padding:5px; text-align:right;'>Rp".formatAngka($total)."</th>
             </tr>
             ".$telah_dibayar."
             <tr>
              <td style='border:1px solid black; padding:5px; text-align:left;' colspan='5'>
               <b>TAGIHAN PEMBAYARAN ".str_replace("KE-SATU", "PERTAMA", "KE-".trim(strtoupper(terbilang($dataProyekInvoice['nomor'] ?? 1))))."</b>
               ".(isset($dataProyekInvoice['keterangan']) && $dataProyekInvoice['keterangan'] !== "" ? " : ".$dataProyekInvoice['keterangan'] : "")."
              </td>
              <th style='border:1px solid black; padding:5px; text-align:right;'>Rp".formatAngka($dataProyekInvoice['tagihan'])."</th>
             </tr>
             <tr>
            </tbody>
           </table>
           <table style='width:100%; text-align:center;'>
            <tr>
             <td>(<i>".trim($terbilang)." Rupiah</i>)</td>
            </tr>
           </table>

           <table style='width:100%;'>
            <tr>
             <td style='width:50%; vertical-align:top;'>
              <table>
               <tr>
                <th colspan='3' style='text-align:left;'>
                 <br>
                 Rekening Pembayaran
                </th>
               </tr>
               <tr>
                <td>Nama Bank</td>
                <td>:</td>
                <td>".($dataBank['nama_bank'] ?? "")."</td>
               </tr>
               <tr>
                <td>Nama Rekening</td>
                <td>:</td>
                <td>".($dataBank['nama_rekening'] ?? "")."</td>
               </tr>
               <tr>
                <td>Nomor Rekening</td>
                <td>:</td>
                <td>".($dataBank['nomor_rekening'] ?? "")."</td>
               </tr>
              </table>
             </td>
             <td style='width:50%; vertical-align:top;'>
              <table style='width:100%; padding-top:40px;'>
               <tr>
                <td>".$list_catatan."</td>
                <td style='width:280px; font-size:14px; text-align:center;'>
                 <div style='text-align:center; font-size:14px;'>Hormat Kami,</div>
                 <div style='text-align:center; font-size:14px; font-weight:bold;'>".$nama_perusahaan."</div>
                 <div style='height:80px;'>".$tanda_tangan."</div>
                 <div style='text-align:center; font-size:14px; font-weight:bold;'>".($dataTandaTangan['nama'] ?? "")."</div>
                 <div style='text-align:center; font-size:14px; font-weight:bold; border-top:1px solid black;'>".($dataTandaTangan['jabatan'] ?? "")."</div>
                </td>
               </tr>
              </table>
             </td>
            </tr>
           </table>
          </div>";

 $nama_file = generateRandomString().".pdf";

 require '../../vendor/autoload.php';
 $mpdf = new \Mpdf\Mpdf();
 $mpdf->SetHTMLHeader('<img src="'.__DIR__.'/../../dist/img/kop.jpg" style="width:100%;">');
 //$mpdf->SetHTMLFooter('<img src="'.__DIR__.'/../../dist/img/footer.png" style="width:100%;">');
 $mpdf->SetWatermarkImage(__DIR__.'/../../dist/img/logo.png', 0.15, [50, 50], [130, 230]);
 $mpdf->showWatermarkImage = true;
 $mpdf->AddPage('P','','','','', 0, 0, 43, 40, 0, 0);
 $mpdf->WriteHTML($html);
 $mpdf->Output($lokasi_folder.$nama_file, 'F');
 echo str_replace("..", "action", $lokasi_folder.$nama_file);

?>