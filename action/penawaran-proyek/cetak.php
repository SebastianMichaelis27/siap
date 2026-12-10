<?php

 include("../bjksadkhrej121lkjkjk.php");

 $lokasi_folder = "../export/";
 if(!is_dir($lokasi_folder))
  { mkdir($lokasi_folder, 0755);
  }
 $lokasi_folder .= $username."/";
 $lokasi_folder .= "penawaran-proyek/";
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
 
 $dataRows = array();
 $query = "select penawaran_proyek.*, concat(penawaran_proyek.kode, '/', lpad(penawaran_proyek.nomor, if(3 > length(penawaran_proyek.nomor), 3, length(penawaran_proyek.nomor)), '0'), '/MIE/', to_roman(month(tanggal)), '/', penawaran_proyek.tahun) as nomor_penawaran, kata_pengantar.kata_pengantar from penawaran_proyek left join kata_pengantar on penawaran_proyek.kata_pengantar_id = kata_pengantar.id where penawaran_proyek.id = '".intval($_POST['id'])."'";
 $execute = mysqli_query($koneksi, $query);

 $id = intval($_POST['id']);
 $execute = $koneksi->prepare("select penawaran_proyek.*, concat(penawaran_proyek.kode, '/', lpad(penawaran_proyek.nomor, if(3 > length(penawaran_proyek.nomor), 3, length(penawaran_proyek.nomor)), '0'), '/MIE/', to_roman(month(tanggal)), '/', penawaran_proyek.tahun) as nomor_penawaran, kata_pengantar.kata_pengantar from penawaran_proyek left join kata_pengantar on penawaran_proyek.kata_pengantar_id = kata_pengantar.id where penawaran_proyek.id = ?");
 $execute->bind_param("i", $id);
 $execute->execute();
 $result = $execute->get_result();
 $dataPenawaran = $result->fetch_assoc();

 $customer_id = $dataPenawaran['customer_id'] ?? null;
 $tanggal = $dataPenawaran['tanggal'] ?? null;
 $kata_pengantar = $dataPenawaran['kata_pengantar'] ?? null;
 $nomor_penawaran = $dataPenawaran['nomor_penawaran'] ?? null;
 $total_keseluruhan = $dataPenawaran['total'];
 $terbilang = terbilang($dataPenawaran['total'] * 1) ?? null;
 
 $execute = $koneksi->prepare("select * from penawaran_proyek_detail where penawaran_proyek_id = ?");
 $execute->bind_param("i", $id);
 $execute->execute();
 $result = $execute->get_result();
 $dataPenawaranProyekDetail = $result->fetch_all(MYSQLI_ASSOC);

 $kelompok = array();
 for($i=0; $i<count($dataPenawaranProyekDetail); $i++)
  { $index = array_search($dataPenawaranProyekDetail[$i]['no_kelompok'], array_column($kelompok, 'no_kelompok'));
    if(strval($index) == "")
     { array_push($kelompok, array(
        "no_kelompok" => $dataPenawaranProyekDetail[$i]['no_kelompok'],
        "nama_kelompok" => $dataPenawaranProyekDetail[$i]['nama_kelompok'],
        "detail" => array(),
       ));
       $index = count($kelompok) - 1;
     }
    array_push($kelompok[$index]['detail'], array(
     "id" => $dataPenawaranProyekDetail[$i]['id'],
     "penawaran_proyek_id" => $dataPenawaranProyekDetail[$i]['penawaran_proyek_id'],
     "uraian" => $dataPenawaranProyekDetail[$i]['uraian'],
     "jumlah" => $dataPenawaranProyekDetail[$i]['jumlah'],
     "satuan" => $dataPenawaranProyekDetail[$i]['satuan'],
     "harga" => $dataPenawaranProyekDetail[$i]['harga'],
     "total" => $dataPenawaranProyekDetail[$i]['total'],
    ));
  }

 $catatan_penawaran_id = $dataPenawaran['catatan_penawaran_id'] ?? "";
 $execute = $koneksi->prepare("select * from catatan_penawaran where id = ?");
 $execute->bind_param("i", $catatan_penawaran_id);
 $execute->execute();
 $result = $execute->get_result();
 $dataCatatan = $result->fetch_assoc();
 $dataPenawaran['catatan'] = isset($dataCatatan['catatan']) && $dataCatatan['catatan'] !== "" ? json_decode($dataCatatan['catatan'], true) : array();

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

 $tanda_tangan_id = $dataPenawaran['tanda_tangan_id'] ?? null;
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
 for($i=0; $i<count($dataPenawaran['catatan']); $i++)
  { $list_catatan .= "<tr>
                       <td style='padding-right:5px; font-size:14px;'>-</td>
                       <td style='font-size:14px;'>".$dataPenawaran['catatan'][$i]."</td>
                      </tr>";
  }
 if($list_catatan !== "")
  { $list_catatan = "<b style='font-size:14px;'>Catatan :</b><br><table border='0' cellpadding='0' cellspacing='0'>".$list_catatan."</table>";
  }

 $html = "<div style='font-size:14px; padding:0px 2cm;'>
           <table style='width:100%; margin:0px; padding:0px;' cellpadding='0px' cellspacing='0px'>
            <tr>
             <td style='width:30px; font-size:14px;'>No</td>
             <td style='text-align:center; width:10px; font-size:14px;'>:</td>
             <td style='width:350px; font-size:14px;'>".$nomor_penawaran."</td>
             <td style='text-align:right; font-size:14px;'>Medan, ".sebutkan_tanggal($tanggal)."</td>
            </tr>
            <tr>
             <td style='font-size:14px;'>Hal</td>
             <td style='font-size:14px; text-align:center;'>:</td>
             <td style='font-size:14px;' colspan='2'>Surat Penawaran</td>
            </tr>
           </table><br><br>
           Kepada Yth,<br><b>".$customer."</b><br>di<br><div style='padding-left:40px;'>Tempat</div>
           <div style='text-align:justify; margin-top:15px;'>
            ".$kata_pengantar."
           </div>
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
              <th style='border:1px solid black; padding:5px; text-align:center;' colspan='5'>TOTAL</th>
              <th style='border:1px solid black; padding:5px; text-align:right;'>Rp".formatAngka($total)."</th>
             </tr>
             <tr>
            </tbody>
           </table>
           Demikianlah penawaran ini dibuat. Atas perhatian dan kerjasamanya kami ucapkan terimakasih.
           <table style='width:100%; margin-top:20px;'>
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