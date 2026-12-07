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

 echo "<input type='hidden' id='txthalamanbast' value='".$halaman."'>
       <input type='hidden' id='txtnhalamanbast' value='".$nhalaman."'>
       <select style='display:none;' id='temp-preview-halaman-bast'>".$option_halaman."</select>";

 echo "<table class='table table-bordered' style='margin-top:5px; margin-bottom:5px;'>
        <tr>
         <th style='padding:2px 4px 2px 4px; width:180px; min-width:180px; max-width:180px;'>Nomor BAST</th>
         <th style='padding:2px 4px 2px 4px; width:90px; min-width:90px; max-width:90px;'>Tanggal</th>
         <th style='padding:2px 4px 2px 4px; min-width:200px;'>Perwakilan Customer</th>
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
  { $dataRows[$i]['nomor_bast'] = $dataProyek['nomor'].".".$dataRows[$i]['nomor']."/".$dataProyek['kode']."/BAST-MIE/".$dataProyek['bulan']."/".$dataProyek['tahun'];
    foreach($dataRows[$i] as $key => &$value)
     { if(strval($value) !== "")
        { if($key == "tanggal_bast" || $key == "tanggal_penyelesaian")
           { $value = date('d-m-Y', strtotime($value));
           }
          else if(is_numeric($value))
           { $value = formatAngka($value);
           }
        }
       $DataEdit .= '<textarea class="textarea_bast_edit-'.$key.'">'.$value.'</textarea>';
     }
    unset($value);

    echo "<tr>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['nomor_bast']."</td>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['tanggal_bast']."</td>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['nama_perwakilan_customer']."</td>
           <td style='padding:2px 4px 2px 4px; text-align:center;'>
            <button type='button' class='btn btn-danger cetak-bast' title='Cetak BAST' onclick='cetakBAST(this);'><i class='fa fa-file-pdf-o'></i></button>
           </td>
           <td style='padding:2px 4px 2px 4px; text-align:center;'>
            <button type='button' class='btn btn-default edit-bast' title='Edit' onclick='editBAST(this);'><i class='fa fa-edit'></i></button>
            <button type='button' class='btn btn-default hapus-bast' title='Hapus' onclick='konfirmasiHapusBAST(this);'><i class='fa fa-trash'></i></button>
           </td>
          </tr>";

  }

 echo " </table>
        <div>Jumlah Halaman : ".formatAngka($nhalaman)."</div>
        <div>Menampilkan ".count($dataRows)." dari ".$nListView." record</div>";

 echo "<div style='display:none;'>".$DataEdit."</div>";

?>