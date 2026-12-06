<?php

 include("../bjksadkhrej121lkjkjk.php");

 date_default_timezone_set('Asia/Jakarta');
 $info = getdate();
 $date = $info['mday'];
 $month = $info['mon'];
 $year = $info['year'];
 $hour = $info['hours'];
 $min = $info['minutes'];
 $sec = $info['seconds'];
 $now = $year."-".str_pad($month,2,"0",STR_PAD_LEFT)."-".str_pad($date,2,"0",STR_PAD_LEFT)." ".str_pad($hour,2,"0",STR_PAD_LEFT).":".str_pad($min,2,"0",STR_PAD_LEFT).":".str_pad($sec,2,"0",STR_PAD_LEFT);

 $is_commit = 1;
 mysqli_autocommit($koneksi, FALSE);

 $Nama_Tabel = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['Nama_Tabel'] ?? '');
 $id = $_POST['id'] ?? null;

 $execute = $koneksi->prepare("select proyek_id, nomor from ".$Nama_Tabel." where id = ?");
 $execute->bind_param("i", $id);
 $execute->execute();
 $result = $execute->get_result();
 $data = $result->fetch_assoc();

 $execute = $koneksi->prepare("select * from proyek_invoice where proyek_id = ? and nomor > ?");
 $execute->bind_param("ii", $data['proyek_id'], $data['nomor']);
 $execute->execute();
 $result = $execute->get_result();
 if($result->num_rows > 0)
  { $is_commit = 0;
    echo "Tidak dapat menghapus Invoice ini dikarenakan masih ada invoice dengan nomor selanjutnya!";
  }

 $query = "insert into log_".$Nama_Tabel." select ".$Nama_Tabel.".*, '".$now."', '".$username."', (select ifnull(max(no_urut), 0) + 1 from log_".$Nama_Tabel." where id = '".intval($_POST['id'])."') from ".$Nama_Tabel." where id = '".intval($_POST['id'])."'";
 $execute = mysqli_query($koneksi, $query);
 if(!$execute)
  { $is_commit = 0;
  }

 $query = "delete from ".$Nama_Tabel." where id = '".intval($_POST['id'])."'";
 $execute = mysqli_query($koneksi, $query);
 if(!$execute)
  { $is_commit = 0;
  }

 $execute = $koneksi->prepare("update proyek set jumlah_invoice = (select count(*) from proyek_invoice where proyek_id = ?) where id = ?");
 $execute->bind_param("ii", $data['proyek_id'], $data['proyek_id']);
 if(!$execute->execute())
  { $is_commit = 0;
  }

 //update dibayar pada tabel proyek_invoice---------------------------------------------------------------------------
 $execute = $koneksi->prepare("update proyek_invoice set dibayar = null where proyek_id = ?");
 $execute->bind_param("i", $data['proyek_id']);
 if(!$execute->execute())
  { $is_commit = 0;
  }

 $execute = $koneksi->prepare("select * from proyek_invoice where proyek_id = ? order by nomor asc");
 $execute->bind_param("i", $data['proyek_id']);
 $execute->execute();
 $result = $execute->get_result();
 $dataProyekInvoice = $result->fetch_all(MYSQLI_ASSOC);

 $execute = $koneksi->prepare("select ifnull(dibayar, 0) as dibayar from proyek where id = ?");
 $execute->bind_param("i", $data['proyek_id']);
 $execute->execute();
 $result = $execute->get_result();
 $dataProyek = $result->fetch_assoc();
 $dibayar = $dataProyek['dibayar'] ?? 0;

 for($i=0; $i<count($dataProyekInvoice); $i++)
  { if($dibayar >= $dataProyekInvoice[$i]['tagihan'])
     { $execute2 = $koneksi->prepare("update proyek_invoice set dibayar = ? where id = ?");
       $execute2->bind_param("ii", $dataProyekInvoice[$i]['tagihan'], $dataProyekInvoice[$i]['id']);
       if(!$execute2->execute())
        { $is_commit = 0;
        }
       $dibayar -= $dataProyekInvoice[$i]['tagihan'];
     }
    else
     { $execute2 = $koneksi->prepare("update proyek_invoice set dibayar = ? where id = ?");
       $execute2->bind_param("ii", $dibayar, $dataProyekInvoice[$i]['id']);
       if(!$execute2->execute())
        { $is_commit = 0;
        }
       $dibayar = 0;
     }
  }
 //update dibayar pada tabel proyek_invoice---------------------------------------------------------------------------

 //set tagihan dan batas_pembayaran pada tabel proyek-----------------------------------------------------------------
 $batas_waktu = null;
 $tagihan = 0;
 $execute = $koneksi->prepare("select * from proyek_invoice where proyek_id = ? and ifnull(dibayar, 0) < ifnull(tagihan, 0) order by batas_waktu asc");
 $execute->bind_param("i", $data['proyek_id']);
 $execute->execute();
 $result = $execute->get_result();
 $dataProyekInvoice = $result->fetch_all(MYSQLI_ASSOC);
 for($i=0; $i<count($dataProyekInvoice); $i++)
  { if($i == 0)
     { $batas_waktu = $dataProyekInvoice[$i]['batas_waktu'];
     }
    $tagihan += $dataProyekInvoice[$i]['tagihan'] - $dataProyekInvoice[$i]['dibayar'];
  }
 $execute = $koneksi->prepare("update proyek set tagihan = ?, batas_pembayaran = ? where id = ?");
 $execute->bind_param("isi", $tagihan, $batas_waktu, $data['proyek_id']);
 if(!$execute->execute())
  { $is_commit = 0;
  }
 //set tagihan dan batas_pembayaran pada tabel proyek-----------------------------------------------------------------

 if($is_commit == 1)
  { mysqli_commit($koneksi);
    echo "1";
  }
 else
  { mysqli_rollback($koneksi);
  }

?>