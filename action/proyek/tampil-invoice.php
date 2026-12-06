<?php

 include("../bjksadkhrej121lkjkjk.php");

 $Nama_Tabel = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['Nama_Tabel'] ?? '');

 $where = " where proyek_id = ?";
 $params = array($_POST['proyek_id'] ?? null);
 $types = "i";

 $execute = $koneksi->prepare("select lpad(proyek.nomor, if(3 > length(proyek.nomor), 3, length(proyek.nomor)), '0') as nomor, proyek.kode, to_roman(month(tanggal)) as bulan, proyek.tahun from proyek where id = ?");
 if(count($params) > 0)
  { $execute->bind_param($types, ...$params);
  }
 $execute->execute();
 $result = $execute->get_result();
 $dataProyek = $result->fetch_assoc();

 $nhalaman = 1;
 $halaman = 1;
 if(isset($_POST['halaman']) && $_POST['halaman'] !== "")
  { $halaman = $_POST['halaman'];
  }

 $nListView = 0;
 $execute = $koneksi->prepare("select count(*) as jlh from ".$Nama_Tabel.$where);
 if(count($params) > 0)
  { $execute->bind_param($types, ...$params);
  }
 $execute->execute();
 $result = $execute->get_result();
 while($row = $result->fetch_assoc())
  { $nListView = $row['jlh'];
  }
 
 if($nListView > $_POST['maxRecord'])
  { $bagi = $nListView / $_POST['maxRecord'];
    $mod = $nListView % $_POST['maxRecord'];
    if($mod == 0)
     { $nhalaman = intval($bagi);
     }
    else
     { $nhalaman = intval($bagi) + 1;
     }
  }

 if($halaman > $nhalaman)
  { $halaman = $nhalaman;
  }
 if($halaman < 1)
  { $halaman = 1;
  }

 $option_halaman = "<option></option>";
 for($i=1; $i<=$nhalaman; $i++)
  { if($i == $halaman)
     { $option_halaman .= "<option value='".$i."' selected>".$i."</option>";
     }
    else
     { $option_halaman .= "<option value='".$i."'>".$i."</option>";
     }
  }

 echo "<input type='hidden' id='txthalamaninvoice' value='".$halaman."'>
       <input type='hidden' id='txtnhalamaninvoice' value='".$nhalaman."'>
       <select style='display:none;' id='temp-preview-halaman-invoice'>".$option_halaman."</select>";

 echo "<table class='table table-bordered' style='margin-top:5px; margin-bottom:5px;'>
        <tr>
         <th style='padding:2px 4px 2px 4px; width:170px; min-width:170px; max-width:170px;'>Nomor Invoice</th>
         <th style='padding:2px 4px 2px 4px; width:90px; min-width:90px; max-width:90px;'>Tanggal</th>
         <th style='padding:2px 4px 2px 4px; width:90px; min-width:90px; max-width:90px;'>Batas Waktu</th>
         <th style='padding:2px 4px 2px 4px; min-width:200px;'>Keterangan</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:120px; max-width:120px; min-width:120px;'>Tagihan</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:120px; max-width:120px; min-width:120px;'>Dibayar</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:50px; max-width:50px; min-width:50px;'>Cetak</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:100px; max-width:100px; min-width:100px;'>Act</th>
        </tr>";

 $descTable = array();
 $query = "desc ".$Nama_Tabel;
 $execute = mysqli_query($koneksi, $query);
 while($row = mysqli_fetch_array($execute))
  { array_push($descTable, array(
     "Field" => $row['Field'],
     "Type" => $row['Type'],
    ));
  }

 $dataRows = array();
 $limit = $halaman * $_POST['maxRecord'];
 $start = $limit - $_POST['maxRecord'];
 $execute = $koneksi->prepare("select ".$Nama_Tabel.".* from ".$Nama_Tabel.$where." order by ".$Nama_Tabel.".nomor asc limit ".intval($_POST['maxRecord'])." offset ".$start);
 if(count($params) > 0)
  { $execute->bind_param($types, ...$params);
  }
 $execute->execute();
 $result = $execute->get_result();
 $dataRows = $result->fetch_all(MYSQLI_ASSOC);

 $DataEdit = "";
 for($i=0; $i<count($dataRows); $i++)
  { $style = '';
    if(date('Y-m-d') >= $dataRows[$i]['batas_waktu'] && $dataRows[$i]['tagihan'] < $dataRows[$i]['dibayar'])
     { $style = " style='color:red; font-weight:bold;'";
     }
     
    $dataRows[$i]['nomor_invoice'] = $dataProyek['nomor'].".".$dataRows[$i]['nomor']."/".$dataProyek['kode']."/INV-MIE/".$dataProyek['bulan']."/".$dataProyek['tahun'];
    foreach($dataRows[$i] as $key => &$value)
     { if(strval($value) !== "")
        { if($key == "tanggal" || $key == "batas_waktu")
           { $value = date('d-m-Y', strtotime($value));
           }
          else if(is_numeric($value))
           { $value = formatAngka($value);
           }
        }
       $DataEdit .= '<textarea class="textarea_invoice_edit-'.$key.'">'.$value.'</textarea>';
     }
    unset($value);

    echo "<tr".$style.">
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['nomor_invoice']."</td>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['tanggal']."</td>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['batas_waktu']."</td>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['keterangan']."</td>
           <td style='padding:2px 4px 2px 4px; text-align:right;'>".$dataRows[$i]['tagihan']."</td>
           <td style='padding:2px 4px 2px 4px; text-align:right;'>".$dataRows[$i]['dibayar']."</td>
           <td style='padding:2px 4px 2px 4px; text-align:center;'>
            <button type='button' class='btn btn-danger cetak' title='Cetak Invoice' onclick='cetak(this);'><i class='fa fa-file-pdf-o'></i></button>
           </td>
           <td style='padding:2px 4px 2px 4px; text-align:center;'>
            <button type='button' class='btn btn-default edit-invoice' title='Edit' onclick='editInvoice(this);'><i class='fa fa-edit'></i></button>
            <button type='button' class='btn btn-default hapus-invoice' title='Hapus' onclick='konfirmasiHapusInvoice(this);'><i class='fa fa-trash'></i></button>
           </td>
          </tr>";

  }

 echo " </table>
        <div>Jumlah Halaman : ".formatAngka($nhalaman)."</div>
        <div>Menampilkan ".count($dataRows)." dari ".$nListView." record</div>";

 echo "<div style='display:none;'>".$DataEdit."</div>";

?>