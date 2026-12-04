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

 echo "<input type='hidden' id='txthalamanpembayaran' value='".$halaman."'>
       <input type='hidden' id='txtnhalamanpembayaran' value='".$nhalaman."'>
       <select style='display:none;' id='temp-preview-halaman-pembayaran'>".$option_halaman."</select>";

 echo "<table class='table table-bordered' style='margin-top:5px; margin-bottom:5px;'>
        <tr>
         <th style='padding:2px 4px 2px 4px; width:90px; min-width:90px; max-width:90px;'>Tanggal</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:120px; max-width:120px; min-width:120px;'>Nominal</th>
         <th style='padding:2px 4px 2px 4px; min-width:200px;'>Metode Pembayaran</th>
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
 $execute = $koneksi->prepare("select ".$Nama_Tabel.".* from ".$Nama_Tabel.$where." order by ".$Nama_Tabel.".tanggal asc limit ".intval($_POST['maxRecord'])." offset ".$start);
 if(count($params) > 0)
  { $execute->bind_param($types, ...$params);
  }
 $execute->execute();
 $result = $execute->get_result();
 $dataRows = $result->fetch_all(MYSQLI_ASSOC);

 $metode_pembayaran_id = array_values(array_unique(array_column($dataRows, 'metode_pembayaran_id')));
 $placeholders = implode(',', array_fill(0, count($metode_pembayaran_id), '?'));
 $types = str_repeat('i', count($metode_pembayaran_id));
 $dataMetodePembayaran = [];
 if(count($metode_pembayaran_id) > 0)
  { $execute = $koneksi->prepare("select * from metode_pembayaran where id in (".$placeholders.")");
    $execute->bind_param($types, ...$metode_pembayaran_id);
    $execute->execute();
    $result = $execute->get_result();
    $dataMetodePembayaran = $result->fetch_all(MYSQLI_ASSOC);
  }

 $DataEdit = "";
 for($i=0; $i<count($dataRows); $i++)
  { foreach($dataRows[$i] as $key => &$value)
     { if(strval($value) !== "")
        { if($key == "tanggal" || $key == "batas_waktu")
           { $value = date('d-m-Y', strtotime($value));
           }
          else if(is_numeric($value))
           { $value = formatAngka($value);
           }
        }
       $DataEdit .= '<textarea class="textarea_pembayaran_edit-'.$key.'">'.$value.'</textarea>';
     }
    unset($value);

    $metode_pembayaran = "";
    $index = array_search($dataRows[$i]['metode_pembayaran_id'], array_column($dataMetodePembayaran, 'id'));
    if(strval($index) !== "")
     { $metode_pembayaran = $dataMetodePembayaran[$index]['metode_pembayaran'];
     }

    echo "<tr>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['tanggal']."</td>
           <td style='padding:2px 4px 2px 4px; text-align:right;'>".$dataRows[$i]['nominal']."</td>
           <td style='padding:2px 4px 2px 4px;'>".$metode_pembayaran."</td>
           <td style='padding:2px 4px 2px 4px; text-align:center;'>
            <button type='button' class='btn btn-default edit-pembayaran' title='Edit' onclick='editPembayaran(this);'><i class='fa fa-edit'></i></button>
            <button type='button' class='btn btn-default hapus-pembayaran' title='Hapus' onclick='konfirmasiHapusPembayaran(this);'><i class='fa fa-trash'></i></button>
           </td>
          </tr>";

  }

 echo " </table>
        <div>Jumlah Halaman : ".formatAngka($nhalaman)."</div>
        <div>Menampilkan ".count($dataRows)." dari ".$nListView." record</div>";

 echo "<div style='display:none;'>".$DataEdit."</div>";

?>