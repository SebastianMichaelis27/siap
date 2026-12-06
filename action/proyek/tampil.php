<?php

 include("../bjksadkhrej121lkjkjk.php");

 $Nama_Tabel = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['Nama_Tabel'] ?? '');

 $where = " where cabang_id = ?";
 $params = array(intval($_POST['cabng_id']));
 $types = "i";

 if(isset($_POST['filter']) && ($_POST['filter'] !== "" || $_POST['filter'] !== "[]"))
  { $filter = json_decode($_POST['filter'], true);
    for($i=0; $i<count($filter); $i++)
     { if($filter[$i]['field'] == "proyek.tanggal")
        { $where .= " and ".preg_replace('/[^a-zA-Z0-9_]/', '', $filter[$i]['field'])." = ?";
          $params[] = date('Y-m-d', strtotime($filter[$i]['value']));
          $types .= "s";
        }
       else if($filter[$i]['field'] == "proyek.nomor_proyek")
        { $where .= " and concat(lpad(".$Nama_Tabel.".nomor, if(3 > length(".$Nama_Tabel.".nomor), 3, length(".$Nama_Tabel.".nomor)), '0'), '/', ".$Nama_Tabel.".kode, '/MIE/', to_roman(month(tanggal)), '/', ".$Nama_Tabel.".tahun) like ?";
          $params[] = "%".$filter[$i]['value']."%";
          $types .= "s";
        }
       else if($filter[$i]['field'] == "proyek.status_proyek")
        { $where .= "";
        }
       else
        { $where .= " and ".preg_replace('/[^a-zA-Z0-9_]/', '', $filter[$i]['field'])." like ?";
          $params[] = "%".$filter[$i]['value']."%";
          $types .= "s";
        }
     }
  }

 if(isset($_POST['status_proyek']) && $_POST['status_proyek'] == "Belum Selesai")
  { $where .= " and ifnull(dibayar, 0) < ifnull(total, 0)";
  }
 else if(isset($_POST['status_proyek']) && $_POST['status_proyek'] == "Sudah Selesai")
  { $where .= " and ifnull(dibayar, 0) >= ifnull(total, 0)";
  }
 else if(isset($_POST['status_proyek']) && $_POST['status_proyek'] == "Jatuh Tempo")
  { $where .= " and ifnull(tagihan, 0) > 0 and batas_pembayaran <= '".date('Y-m-d')."'";
  }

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

 echo "<input type='hidden' id='txthalaman' value='".$halaman."'>
       <input type='hidden' id='txtnhalaman' value='".$nhalaman."'>
       <select style='display:none;' id='temp-preview-halaman'>".$option_halaman."</select>";

 echo "<table class='table table-bordered' style='margin-top:5px; margin-bottom:5px;'>
        <tr>
         <th style='padding:2px 4px 2px 4px; width:80px; min-width:80px; max-width:80px;'>Tanggal</th>
         <th style='padding:2px 4px 2px 4px; width:135px; min-width:135px; max-width:135px;'>No. Proyek</th>
         <th style='padding:2px 4px 2px 4px; min-width:180px;'>Customer</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:100px; max-width:100px; min-width:100px;'>Total</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:120px; max-width:120px; min-width:120px;'>Dibayar</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:70px; max-width:70px; min-width:70px;'>Invoice</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:70px; max-width:70px; min-width:70px;'>BAST</th>
         <th style='padding:2px 4px 2px 4px; text-align:center; width:120px; max-width:120px; min-width:120px;'>Tagihan</th>
         <th style='padding:2px 4px 2px 4px; width:80px; max-width:80px; min-width:80px;'>Batas</th>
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
 $execute = $koneksi->prepare("select ".$Nama_Tabel.".*, concat(lpad(".$Nama_Tabel.".nomor, if(3 > length(".$Nama_Tabel.".nomor), 3, length(".$Nama_Tabel.".nomor)), '0'), '/', ".$Nama_Tabel.".kode, '/MIE/', to_roman(month(tanggal)), '/', ".$Nama_Tabel.".tahun) as nomor_proyek from ".$Nama_Tabel.$where." order by ".$Nama_Tabel.".tanggal desc, ".$Nama_Tabel.".id desc limit ".intval($_POST['maxRecord'])." offset ".$start);
 if(count($params) > 0)
  { $execute->bind_param($types, ...$params);
  }
 $execute->execute();
 $result = $execute->get_result();
 $dataRows = $result->fetch_all(MYSQLI_ASSOC);

 $DataEdit = "";
 for($i=0; $i<count($dataRows); $i++)
  { $style = '';
    if(date('Y-m-d') >= $dataRows[$i]['batas_pembayaran'] && $dataRows[$i]['tagihan'] > 0)
     { $style = " style='color:red; font-weight:bold;'";
     }

    foreach($dataRows[$i] as $key => &$value)
     { if(strval($value) !== "")
        { if($key == "tanggal" || $key == "batas_pembayaran")
           { $value = date('d-m-Y', strtotime($value));
           }
          else if(is_numeric($value))
           { $value = formatAngka($value);
           }
        }
       $DataEdit .= '<textarea class="textarea_edit-'.$key.'">'.$value.'</textarea>';
     }
    unset($value);

    $detail = array();
    if(isset($dataRows[$i]['detail']) && $dataRows[$i]['detail'] !== "")
     { $detail = json_decode($dataRows[$i]['detail'], true);
     }
    $kelompok = array();
    for($j=0; $j<count($detail); $j++)
     { $jndex = array_search($detail[$j]['no_kelompok'], array_column($kelompok, 'no_kelompok'));
       if(strval($jndex) == "")
        { array_push($kelompok, array(
           "no_kelompok" => $detail[$j]['no_kelompok'],
           "nama_kelompok" => $detail[$j]['nama_kelompok'],
           "detail" => array(),
          ));
          $jndex = count($kelompok) - 1;
        }
       array_push($kelompok[$jndex]['detail'], array(
        "id" => $detail[$j]['id'],
        "proyek_id" => $detail[$j]['proyek_id'],
        "uraian" => $detail[$j]['uraian'],
        "jumlah" => $detail[$j]['jumlah'],
        "satuan" => $detail[$j]['satuan'],
        "harga" => $detail[$j]['harga'],
        "total" => $detail[$j]['total'],
       ));
     }
    $DataEdit .= "<div class='div-detail_kelompok'>";
    for($j=0; $j<count($kelompok); $j++)
     { $DataEdit .= "<textarea class='detail_kelompok-nama_kelompok'>".$kelompok[$j]['nama_kelompok']."</textarea>
                     <div class='detail_kelompok-detail_barang'>";
       for($k=0; $k<count($kelompok[$j]['detail']); $k++)
        { $DataEdit .= "<textarea class='detail_barang-id'>".$kelompok[$j]['detail'][$k]['id']."</textarea>
                        <textarea class='detail_barang-uraian'>".$kelompok[$j]['detail'][$k]['uraian']."</textarea>
                        <textarea class='detail_barang-jumlah'>".formatAngka($kelompok[$j]['detail'][$k]['jumlah'])."</textarea>
                        <textarea class='detail_barang-satuan'>".$kelompok[$j]['detail'][$k]['satuan']."</textarea>
                        <textarea class='detail_barang-harga'>".formatAngka($kelompok[$j]['detail'][$k]['harga'])."</textarea>
                        <textarea class='detail_barang-total'>".formatAngka($kelompok[$j]['detail'][$k]['total'])."</textarea>";
        }
       $DataEdit .= "</div>";
     }
    $DataEdit .= "</div>";


    $no_telp_customer = array();
    if(isset($dataRows[$i]['no_telp_customer']) && $dataRows[$i]['no_telp_customer'] !== "")
     { $no_telp_customer = json_decode($dataRows[$i]['no_telp_customer'], true);
     }
    $DataEdit .= "<div class='detail-no_telp_customer'>";
    foreach($no_telp_customer as $key => $value)
     { foreach($value as $key2 => $value2)
        { $DataEdit .= '<textarea class="detail-no_telp_customer-'.$key2.'">'.$value2.'</textarea>';
        }
     }
    $DataEdit .= "</div>";

    $no_wa_customer = array();
    if(isset($dataRows[$i]['no_wa_customer']) && $dataRows[$i]['no_wa_customer'] !== "")
     { $no_wa_customer = json_decode($dataRows[$i]['no_wa_customer'], true);
     }
    $DataEdit .= "<div class='detail-no_wa_customer'>";
    foreach($no_wa_customer as $key => $value)
     { foreach($value as $key2 => $value2)
        { $DataEdit .= '<textarea class="detail-no_wa_customer-'.$key2.'">'.$value2.'</textarea>';
        }
     }
    $DataEdit .= "</div>";

    $email_customer = array();
    if(isset($dataRows[$i]['email_customer']) && $dataRows[$i]['email_customer'] !== "")
     { $email_customer = json_decode($dataRows[$i]['email_customer'], true);
     }
    $DataEdit .= "<div class='detail-email_customer'>";
    foreach($email_customer as $key => $value)
     { foreach($value as $key2 => $value2)
        { $DataEdit .= '<textarea class="detail-email_customer-'.$key2.'">'.$value2.'</textarea>';
        }
     }
    $DataEdit .= "</div>";

    echo "<tr".$style.">
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['tanggal']."</td>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['nomor_proyek']."</td>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['nama_customer']."</td>
           <td style='padding:2px 4px 2px 4px; text-align:right;'>".($dataRows[$i]['total'] ?? 0)."</td>
           <td style='padding:2px 4px 2px 4px; text-align:right;'>
            <button type='button' class='btn btn-default set-pembayaran' title='Pembayaran' onclick='setPembayaran(this);'><i class='fa fa-money'></i> &nbsp".($dataRows[$i]['dibayar'] ?? 0)."</button>
           </td>
           <td style='padding:2px 4px 2px 4px; text-align:center;'>
            <button type='button' class='btn btn-default set-invoice' title='Set Invoice' onclick='setInvoice(this);'><i class='fa fa-file-pdf-o'></i> ".($dataRows[$i]['jumlah_invoice'] ?? 0)."</button>
           </td>
           <td style='padding:2px 4px 2px 4px; text-align:center;'>
            <button type='button' class='btn btn-default set-bast' title='Set BAST' onclick='setBAST(this);'><i class='fa fa-file-pdf-o'></i> ".($dataRows[$i]['jumlah_bast'] ?? 0)."</button>
           </td>
           <td style='padding:2px 4px 2px 4px; text-align:right;'>".($dataRows[$i]['tagihan'] !== "0" ? $dataRows[$i]['tagihan'] : "")."</td>
           <td style='padding:2px 4px 2px 4px;'>".$dataRows[$i]['batas_pembayaran']."</td>
           <td style='padding:2px 4px 2px 4px; text-align:center;'>
            <button type='button' class='btn btn-default edit' title='Edit' onclick='edit(this);'><i class='fa fa-edit'></i></button>
            <button type='button' class='btn btn-default hapus' title='Hapus' onclick='konfirmasiHapus(this);'><i class='fa fa-trash'></i></button>
           </td>
          </tr>";

  }

 echo " </table>
        <div>Jumlah Halaman : ".formatAngka($nhalaman)."</div>
        <div>Menampilkan ".count($dataRows)." dari ".$nListView." record</div>";

 echo "<div style='display:none;'>".$DataEdit."</div>";

?>