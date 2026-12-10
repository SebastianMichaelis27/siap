<?php

 include("../bjksadkhrej121lkjkjk.php");

 $lokasi_folder = "../export/";
 if(!is_dir($lokasi_folder))
  { mkdir($lokasi_folder, 0755);
  }
 $lokasi_folder .= $username."/";
 $lokasi_folder .= "proyek-bast/";
 if(!is_dir($lokasi_folder))
  { mkdir($lokasi_folder, 0755);
  }
 deleteDirectory($lokasi_folder);
 if(!is_dir($lokasi_folder))
  { mkdir($lokasi_folder, 0755);
  }

 $id = intval($_POST['id']);

 $execute = $koneksi->prepare("select * from perusahaan");
 $execute->execute();
 $result = $execute->get_result();
 $perusahaan = $result->fetch_assoc();

 $execute = $koneksi->prepare("select * from proyek_bast where id = ?");
 $execute->bind_param("i", $id);
 $execute->execute();
 $result = $execute->get_result();
 $proyekBAST = $result->fetch_assoc();

 $execute = $koneksi->prepare("select * from tanda_tangan where id = ?");
 $execute->bind_param("i", $proyekBAST['tanda_tangan_id']);
 $execute->execute();
 $result = $execute->get_result();
 $dataTandaTangan = $result->fetch_assoc();

 $tanda_tangan = "";
 if(isset($dataTandaTangan['file_ttd']) && $dataTandaTangan['file_ttd'] !== "" && file_exists("../../gambar/tanda-tangan/".$dataTandaTangan['file_ttd']))
  { $tanda_tangan = "<img src='../../gambar/tanda-tangan/".$dataTandaTangan['file_ttd']."' style='height:80px;'>";
  }
 else
  { $tanda_tangan = "<br><br><br><br>";
  }

 $execute = $koneksi->prepare("select lpad(proyek.nomor, if(3 > length(proyek.nomor), 3, length(proyek.nomor)), '0') as nomor, proyek.kode, to_roman(month(tanggal)) as bulan, proyek.tahun, proyek.nama_customer, proyek.alamat_customer, proyek.kabupaten_kota_customer, proyek.provinsi_customer from proyek where id = ?");
 $execute->bind_param("i", $proyekBAST['proyek_id']);
 $execute->execute();
 $result = $execute->get_result();
 $dataProyek = $result->fetch_assoc();

 $nomor_bast = $dataProyek['nomor'].".".$proyekBAST['nomor']."/".$dataProyek['kode']."/BAST-MIE/".$dataProyek['bulan']."/".$dataProyek['tahun'];;
 $alamat_customer = $dataProyek['alamat_customer'];
 if(isset($dataProyek['kabupaten_kota_customer']) && $dataProyek['kabupaten_kota_customer'] !== "")
  { $alamat_customer .= " ".$dataProyek['kabupaten_kota_customer'];
  }
 if(isset($dataProyek['provinsi_customer']) && $dataProyek['provinsi_customer'] !== "")
  { $alamat_customer .= " ".$dataProyek['provinsi_customer'];
  }

 $html = "<div style='font-size:14px; padding:0px 2cm;'>
           <div style='text-align:center;'>
            <b style='font-size:16px; border-bottom:1px solid black;'>BERITA ACARA SERAH TERIMA PEKERJAAN</b>
            <div>".$nomor_bast."</div>
           </div>
           <br><br>
           Pada hari ini, ".sebutkanHari($proyekBAST['tanggal_bast'])." Tanggal ".sebutkan_tanggal($proyekBAST['tanggal_bast']).", yang bertanda tangan dibawah ini :
           <table>
            <tr>
             <td style='text-align:right; padding-top:10px; vertical-align:top;'>1.</td>
             <td style='padding-left:5px; padding-top:10px; vertical-align:top; text-align:justify;'>
              <b>".$proyekBAST['nama_perwakilan_customer']."</b> selaku perwakilan dari <b>".$dataProyek['nama_customer']."</b><br>
              Dalam hal ini bertindak untuk dan atas nama serta kepentingan dari <b>".$dataProyek['nama_customer']."</b> yang beralamat di ".$alamat_customer."
             </td>
            </tr>
            <tr>
             <td colspan='2' style='padding-top:10px; padding-bottom:10px;'>Selanjutnya disebut <b>PIHAK PERTAMA</b></td>
            </tr>
            <tr>
             <td style='text-align:right; vertical-align:top;'>2.</td>
             <td style='padding-left:5px; vertical-align:top; text-align:justify;'>
              <b>".$dataTandaTangan['nama']."</b> selaku perwakilan dari <b>".$perusahaan['nama_perusahaan']."</b><br>
              Dalam hal ini bertindak untuk dan atas nama serta kepentingan dari <b>".$perusahaan['nama_perusahaan']."</b> selaku vendor yang beralamat di ".$perusahaan['alamat_perusahaan']."
             </td>
            </tr>
            <tr>
             <td colspan='2' style='padding-top:10px; padding-bottom:10px;'>Selanjutnya disebut <b>PIHAK KEDUA</b></td>
            </tr>
           </table>
           <table>
            <tr>
             <td style='text-align:justify; vertical-align:top; padding-bottom:10px;'>
             <b>PIHAK PERTAMA</b> telah memeriksa pekerjaan <b><u><i>".$proyekBAST['uraian_pekerjaan']."</i></u></b> yang berlokasi di ".$proyekBAST['lokasi_pekerjaan'].".
             </td>
            </tr>
            <tr>
             <td style='text-align:justify; vertical-align:top; padding-bottom:10px;'>
              Adapun pekerjaan <b><u><i>".$proyekBAST['uraian_pekerjaan']."</i></u></b> telah diselesaikan pada tanggal ".sebutkan_tanggal($proyekBAST['tanggal_penyelesaian'])." dan diterima dengan keadaan baik.
             </td>
            </tr>
            <tr>
             <td style='text-align:justify; vertical-align:top; padding-bottom:20px;'>
              Demikian Beria Acara Serah Terima Pekerjaan ini dibuat dengan sebenarnya tanpa ada paksaan dari pihak manapun.
             </td>
            </tr>
           </table>
           <table style='width:100%;'>
            <tr>
             <td colspan='2' style='padding-bottom:15px; font-weight:bold;'>
              Medan, ".sebutkan_tanggal($proyekBAST['tanggal_bast'])."
             </td>
            </tr>
            <tr>
             <th style='width:50%; vertical-align:top; text-align:left;'>
              PIHAK KEDUA<br>
              ".$perusahaan['nama_perusahaan']."<br>
              ".$tanda_tangan."<br>
              ".$dataTandaTangan['nama']."
             </th> 
             <th style='width:50%; vertical-align:top; text-align:left;'>
              PIHAK PERTAMA<br>
              ".$dataProyek['nama_customer']."<br>
              <br><br><br><br><br>
              ".$proyekBAST['nama_perwakilan_customer']."
             </th> 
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