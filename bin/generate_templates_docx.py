import os
import zipfile
from xml.sax.saxutils import escape

TEMPLATE_DIR = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'storage', 'templates')
os.makedirs(TEMPLATE_DIR, exist_ok=True)

TEMPLATES = [
    {
        'docxName': 'template_pengantar_magang_prodi_TI.docx',
        'type': 'internship',
        'title': 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        'prodiName': 'D4 Teknik Informatika',
        'kaprodiName': 'Bambang Warsuta, S.Kom., M.T.I.',
        'kaprodiNip': '197300781002045008',
        'kajurName': 'Dr. Hata Maulana, S.Si., M.T.',
        'kajurNip': '197905042006041002',
        'markers': ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_pengantar_magang_prodi_TMD.docx',
        'type': 'internship',
        'title': 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        'prodiName': 'D4 Teknik Multimedia Digital',
        'kaprodiName': 'Mira Rosalina, S.Pd., M.T.',
        'kaprodiNip': '198001012005012003',
        'kajurName': 'Dr. Hata Maulana, S.Si., M.T.',
        'kajurNip': '197905042006041002',
        'markers': ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_pengantar_magang_prodi_TMJ.docx',
        'type': 'internship',
        'title': 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        'prodiName': 'D4 Teknik Multimedia dan Jaringan',
        'kaprodiName': 'Susana Dwi Yulianti, M.Kom.',
        'kaprodiNip': '198102022006021004',
        'kajurName': 'Dr. Hata Maulana, S.Si., M.T.',
        'kajurNip': '197905042006041002',
        'markers': ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_pengantar_magang_prodi_RKS.docx',
        'type': 'internship',
        'title': 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        'prodiName': 'D4 Rekayasa Keamanan Siber',
        'kaprodiName': 'Iik Muhamad Malik Matin, S.Kom., M.T.',
        'kaprodiNip': '199408202022031009',
        'kajurName': 'Dr. Hata Maulana, S.Si., M.T.',
        'kajurNip': '197905042006041002',
        'markers': ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_pengantar_magang_prodi_TKJ.docx',
        'type': 'internship',
        'title': 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        'prodiName': 'D1 Teknik Komputer dan Jaringan',
        'kaprodiName': 'Eko Prasetyo, S.T., M.Kom.',
        'kaprodiNip': '198304042008041006',
        'kajurName': 'Dr. Hata Maulana, S.Si., M.T.',
        'kajurNip': '197905042006041002',
        'markers': ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_surat_aktif_jtik.docx',
        'type': 'dept_kajur',
        'title': 'SURAT KETERANGAN MAHASISWA AKTIF',
        'kajurName': 'Dr. Hata Maulana, S.Si., M.T.',
        'kajurNip': '197905042006041002',
        'desc': 'Ketua Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta menerangkan dengan sebenarnya bahwa mahasiswa yang tercantum di bawah ini adalah benar mahasiswa aktif pada semester berjalan tahun akademik 2026/2027.',
        'markers': ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_rekomendasi_lomba_jtik.docx',
        'type': 'dept_kajur',
        'title': 'SURAT REKOMENDASI DELEGASI KOMPETISI / LOMBA',
        'kajurName': 'Dr. Hata Maulana, S.Si., M.T.',
        'kajurNip': '197905042006041002',
        'desc': 'Pimpinan Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta memberikan izin, penugasan resmi, dan rekomendasi penuh kepada mahasiswa berikut untuk mewakili kampus pada kompetisi akademik tingkat nasional.',
        'markers': ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_persetujuan_mbkm_jtik.docx',
        'type': 'dept_kaprodi',
        'title': 'SURAT PERSETUJUAN PROGRAM MBKM',
        'kaprodiName': 'Bambang Warsuta, S.Kom., M.T.I.',
        'kaprodiNip': '197300781002045008',
        'desc': 'Kepala Program Studi di lingkungan Jurusan Teknik Informatika dan Komputer menyetujui keikutsertaan mahasiswa berikut pada program Merdeka Belajar Kampus Merdeka (MBKM) sesuai konversi mata kuliah kurikulum yang berlaku.',
        'markers': ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_persetujuan_ta_jtik.docx',
        'type': 'thesis_approval',
        'title': 'LEMBAR PENGESAHAN TUGAS AKHIR',
        'desc': 'Telah diperiksa dan disetujui Laporan Tugas Akhir / Skripsi mahasiswa di bawah ini untuk diajukan dalam sidang evaluasi Tugas Akhir Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta.',
        'markers': ['{{ttd}}', '{{qr_verifikasi}}'],
    },
    {
        'docxName': 'template_bebas_pustaka_mandiri.docx',
        'type': 'self_clearance',
        'title': 'SURAT PERNYATAAN BEBAS PERPUSTAKAAN MANDIRI',
        'desc': 'Yang bertanda tangan di bawah ini menyatakan dengan sesungguhnya bahwa saya tidak memiliki tanggungan atau tunggakan peminjaman buku perpustakaan maupun tanggungan administrasi terkait lainnya.',
        'markers': ['{{ttd}}', '{{qr_verifikasi}}'],
    },
]

CONTENT_TYPES_XML = '''<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>'''

RELS_XML = '''<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>'''


def p(runs, align='left', space_before=0, space_after=80, border_bottom=False, line=276):
    ppr = f'<w:pPr><w:jc w:val="{align}"/>'
    ppr += f'<w:spacing w:before="{space_before}" w:after="{space_after}" w:line="{line}" w:lineRule="auto"/>'
    if border_bottom:
        ppr += '<w:pBdr><w:bottom w:val="double" w:sz="12" w:space="4" w:color="000000"/></w:pBdr>'
    ppr += '</w:pPr>'
    return f'<w:p>{ppr}{"".join(runs)}</w:p>'


def r(text, bold=False, underline=False, size_pt=10, color='1A1A1A', font='Arial'):
    sz = int(size_pt * 2)
    rpr = f'<w:rPr><w:rFonts w:ascii="{font}" w:hAnsi="{font}" w:cs="{font}"/>'
    if bold:
        rpr += '<w:b/>'
    if underline:
        rpr += '<w:u w:val="single"/>'
    rpr += f'<w:color w:val="{color}"/><w:sz w:val="{sz}"/><w:szCs w:val="{sz}"/></w:rPr>'
    return f'<w:r>{rpr}<w:t xml:space="preserve">{escape(text)}</w:t></w:r>'


def borderless_table(rows_xml, col_widths_dxa):
    grid = ''.join(f'<w:gridCol w:w="{w}"/>' for w in col_widths_dxa)
    tbl_pr = '''<w:tblPr>
      <w:tblW w:w="0" w:type="auto"/>
      <w:tblBorders>
        <w:top w:val="none" w:sz="0" w:space="0" w:color="auto"/>
        <w:left w:val="none" w:sz="0" w:space="0" w:color="auto"/>
        <w:bottom w:val="none" w:sz="0" w:space="0" w:color="auto"/>
        <w:right w:val="none" w:sz="0" w:space="0" w:color="auto"/>
        <w:insideH w:val="none" w:sz="0" w:space="0" w:color="auto"/>
        <w:insideV w:val="none" w:sz="0" w:space="0" w:color="auto"/>
      </w:tblBorders>
    </w:tblPr>'''
    return f'<w:tbl>{tbl_pr}<w:tblGrid>{grid}</w:tblGrid>{"".join(rows_xml)}</w:tbl>'


def cell(paragraphs_xml, width_dxa):
    return f'<w:tc><w:tcPr><w:tcW w:w="{width_dxa}" w:type="dxa"/></w:tcPr>{"".join(paragraphs_xml)}</w:tc>'


def build_data_table(fields):
    rows = []
    for label, val in fields:
        c0 = cell([p([r('', size_pt=9.5)], space_after=40)], 360)
        c1 = cell([p([r(label, size_pt=9.5)], space_after=40)], 1850)
        c2 = cell([p([r(':', size_pt=9.5)], space_after=40)], 220)
        c3 = cell([p([r(val, size_pt=9.5)], space_after=40)], 6800)
        rows.append(f'<w:tr>{c0}{c1}{c2}{c3}</w:tr>')
    return borderless_table(rows, [360, 1850, 220, 6800])


def build_document_xml(t):
    parts = []

    # 1. Kop Surat Resmi PNJ
    parts.append(p([r('KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI', bold=True, size_pt=10.5, color='000000')], align='center', space_after=20))
    parts.append(p([r('POLITEKNIK NEGERI JAKARTA', bold=True, size_pt=13, color='000000')], align='center', space_after=20))
    parts.append(p([r('JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER', bold=True, size_pt=11, color='000000')], align='center', space_after=20))
    parts.append(p([r('Jalan Prof. DR. G. A. Siwabessy, Kampus UI, Depok 16425', size_pt=8.5, color='000000')], align='center', space_after=20))
    parts.append(p([r('Telepon (021) 7270036, Laman: http://www.pnj.ac.id, Posel: humas@pnj.ac.id', size_pt=8, color='000000')], align='center', space_after=160, border_bottom=True))

    # 2. Judul & Nomor Surat
    has_number = '{{nomor_surat}}' in t['markers']
    parts.append(p([r(t['title'], bold=True, underline=True, size_pt=12, color='000000')], align='center', space_before=120, space_after=40 if has_number else 200))
    if has_number:
        parts.append(p([
            r('Nomor: ', bold=True, size_pt=10.5, color='0F172A'),
            r('${{nomor_surat}}', bold=True, size_pt=10.5, color='0F172A', font='Courier New'),
        ], align='center', space_after=240))

    # 3. Konten per tipe
    ttype = t['type']
    if ttype == 'internship':
        parts.append(p([r('Yang bertanda tangan di bawah ini menerangkan bahwa mahasiswa Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta yang tercantum di bawah ini memenuhi syarat akademik untuk melaksanakan kegiatan Praktik Kerja Lapangan (PKL) / Magang:', size_pt=9.5)], align='both', space_after=160))
        parts.append(build_data_table([
            ('Nama Mahasiswa', '[Nama Lengkap Mahasiswa]'),
            ('NIM', '[Nomor Induk Mahasiswa]'),
            ('Program Studi', t['prodiName']),
            ('Semester', '5 (Ganjil)'),
        ]))
        parts.append(p([r('Demikian surat pengantar ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.', size_pt=9.5)], space_before=180, space_after=900))

        left_col = cell([
            p([r('', size_pt=9.5)], space_after=40),
            p([r('Mengetahui,', size_pt=9.5)], space_after=20),
            p([r(f"Kepala Program Studi {t['prodiName']}", bold=True, size_pt=9)], space_after=520),
            p([r('${{ttd_1}}', bold=True, size_pt=10, color='14803D', font='Courier New')], space_after=520),
            p([r(t['kaprodiName'], bold=True, size_pt=9.5)], space_after=20),
            p([r(f"NIP {t['kaprodiNip']}", size_pt=8.5, color='4D4D4D')], space_after=20),
        ], 5200)
        right_col = cell([
            p([r('Depok, 12 Agustus 2026', size_pt=9.5)], space_after=40),
            p([r('', size_pt=9.5)], space_after=20),
            p([r('Ketua Jurusan Teknik Informatika dan Komputer', bold=True, size_pt=9)], space_after=520),
            p([r('${{ttd_2}}', bold=True, size_pt=10, color='14803D', font='Courier New')], space_after=520),
            p([r(t['kajurName'], bold=True, size_pt=9.5)], space_after=20),
            p([r(f"NIP {t['kajurNip']}", size_pt=8.5, color='4D4D4D')], space_after=20),
        ], 4000)
        parts.append(borderless_table([f'<w:tr>{left_col}{right_col}</w:tr>'], [5200, 4000]))
        parts.append(p([r('Kode QR Verifikasi Keabsahan:', size_pt=8, color='595959')], align='center', space_before=360, space_after=480))
        parts.append(p([r('${{qr_verifikasi}}', bold=True, size_pt=10, color='0D7D9E', font='Courier New')], align='center', space_after=400))

    elif ttype == 'dept_kajur':
        parts.append(p([r(t['desc'], size_pt=9.5)], align='both', space_after=160))
        parts.append(build_data_table([
            ('Nama Mahasiswa', '[Nama Lengkap Mahasiswa]'),
            ('NIM', '[Nomor Induk Mahasiswa]'),
            ('Program Studi', '[Program Studi Terdaftar]'),
            ('Semester', '5 (Ganjil)'),
        ]))
        parts.append(p([r('Demikian surat ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.', size_pt=9.5)], space_before=180, space_after=2200))

        left_col = cell([
            p([r('', size_pt=9.5)], space_after=560),
            p([r('Kode QR Verifikasi Dokumen:', size_pt=8, color='595959')], space_after=480),
            p([r('${{qr_verifikasi}}', bold=True, size_pt=10, color='0D7D9E', font='Courier New')], space_after=400),
        ], 5400)
        right_col = cell([
            p([r('Depok, 12 Agustus 2026', size_pt=9.5)], space_after=40),
            p([r('Ketua Jurusan Teknik Informatika dan Komputer', bold=True, size_pt=9)], space_after=520),
            p([r('${{ttd_1}}', bold=True, size_pt=10, color='14803D', font='Courier New')], space_after=520),
            p([r(t['kajurName'], bold=True, size_pt=9.5)], space_after=20),
            p([r(f"NIP {t['kajurNip']}", size_pt=8.5, color='4D4D4D')], space_after=20),
        ], 3800)
        parts.append(borderless_table([f'<w:tr>{left_col}{right_col}</w:tr>'], [5400, 3800]))

    elif ttype == 'dept_kaprodi':
        parts.append(p([r(t['desc'], size_pt=9.5)], align='both', space_after=160))
        parts.append(build_data_table([
            ('Nama Mahasiswa', '[Nama Lengkap Mahasiswa]'),
            ('NIM', '[Nomor Induk Mahasiswa]'),
            ('Program Studi', '[Program Studi Mahasiswa]'),
            ('Mitra MBKM', '[Nama Perusahaan / Institusi Mitra]'),
        ]))
        parts.append(p([r('Demikian surat persetujuan ini diterbitkan untuk dipergunakan sesuai ketentuan konversi SKS kurikulum.', size_pt=9.5)], space_before=180, space_after=2200))

        left_col = cell([
            p([r('', size_pt=9.5)], space_after=560),
            p([r('Kode QR Verifikasi Dokumen:', size_pt=8, color='595959')], space_after=480),
            p([r('${{qr_verifikasi}}', bold=True, size_pt=10, color='0D7D9E', font='Courier New')], space_after=400),
        ], 5400)
        right_col = cell([
            p([r('Depok, 12 Agustus 2026', size_pt=9.5)], space_after=40),
            p([r('Kepala Program Studi,', bold=True, size_pt=9)], space_after=520),
            p([r('${{ttd_1}}', bold=True, size_pt=10, color='14803D', font='Courier New')], space_after=520),
            p([r(t['kaprodiName'], bold=True, size_pt=9.5)], space_after=20),
            p([r(f"NIP {t['kaprodiNip']}", size_pt=8.5, color='4D4D4D')], space_after=20),
        ], 3800)
        parts.append(borderless_table([f'<w:tr>{left_col}{right_col}</w:tr>'], [5400, 3800]))

    elif ttype == 'thesis_approval':
        parts.append(p([r(t['desc'], size_pt=9.5)], align='both', space_after=160))
        parts.append(build_data_table([
            ('Nama Mahasiswa', '[Nama Lengkap Mahasiswa]'),
            ('NIM', '[Nomor Induk Mahasiswa]'),
            ('Program Studi', '[Program Studi Terdaftar]'),
            ('Judul Tugas Akhir', '[Judul Lengkap Laporan Tugas Akhir / Skripsi]'),
        ]))
        parts.append(p([r('Dinyatakan telah memenuhi syarat kelayakan untuk diujikan dalam sidang Tugas Akhir Jurusan Teknik Informatika dan Komputer.', size_pt=9.5)], space_before=180, space_after=1800))

        left_col = cell([
            p([r('', size_pt=9.5)], space_after=40),
            p([r('Pemohon / Mahasiswa,', bold=True, size_pt=9.5)], space_after=1040),
            p([r('[Nama Mahasiswa]', bold=True, size_pt=9.5)], space_after=20),
            p([r('NIM. [Nomor Induk Mahasiswa]', size_pt=8.5, color='4D4D4D')], space_after=20),
        ], 5200)
        right_col = cell([
            p([r('Depok, 12 Agustus 2026', size_pt=9.5)], space_after=40),
            p([r('Dosen Pembimbing Tugas Akhir,', bold=True, size_pt=9.5)], space_after=520),
            p([r('${{ttd}}', bold=True, size_pt=10, color='14803D', font='Courier New')], space_after=520),
            p([r('[Nama Dosen Pembimbing]', bold=True, size_pt=9.5)], space_after=20),
            p([r('NIP. [NIP Dosen Pembimbing]', size_pt=8.5, color='4D4D4D')], space_after=20),
        ], 4000)
        parts.append(borderless_table([f'<w:tr>{left_col}{right_col}</w:tr>'], [5200, 4000]))
        parts.append(p([r('Kode QR Verifikasi Pengesahan:', size_pt=8, color='595959')], align='center', space_before=360, space_after=480))
        parts.append(p([r('${{qr_verifikasi}}', bold=True, size_pt=10, color='0D7D9E', font='Courier New')], align='center', space_after=400))

    elif ttype == 'self_clearance':
        parts.append(p([r(t['desc'], size_pt=9.5)], align='both', space_after=160))
        parts.append(build_data_table([
            ('Nama Mahasiswa', '[Nama Lengkap Mahasiswa]'),
            ('NIM', '[Nomor Induk Mahasiswa]'),
            ('Program Studi', '[Program Studi Terdaftar]'),
            ('Semester / TA', 'Semester Akhir (Yudisium 2026)'),
        ]))
        parts.append(p([r('Surat pernyataan mandiri ini saya buat dengan sadar dan penuh tanggung jawab untuk keperluan administrasi yudisium kelulusan.', size_pt=9.5)], space_before=180, space_after=2200))

        left_col = cell([
            p([r('', size_pt=9.5)], space_after=560),
            p([r('Kode QR Validasi Mandiri:', size_pt=8, color='595959')], space_after=480),
            p([r('${{qr_verifikasi}}', bold=True, size_pt=10, color='0D7D9E', font='Courier New')], space_after=400),
        ], 5400)
        right_col = cell([
            p([r('Depok, 12 Agustus 2026', size_pt=9.5)], space_after=40),
            p([r('Yang Membuat Pernyataan,', bold=True, size_pt=9)], space_after=520),
            p([r('${{ttd}}', bold=True, size_pt=10, color='14803D', font='Courier New')], space_after=520),
            p([r('[Nama Mahasiswa]', bold=True, size_pt=9.5)], space_after=20),
            p([r('NIM. [Nomor Induk Mahasiswa]', size_pt=8.5, color='4D4D4D')], space_after=20),
        ], 3800)
        parts.append(borderless_table([f'<w:tr>{left_col}{right_col}</w:tr>'], [5400, 3800]))

    sect_pr = '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1080" w:right="1152" w:bottom="1080" w:left="1152"/></w:sectPr>'
    return f'''<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>
    {"".join(parts)}
    {sect_pr}
  </w:body>
</w:document>'''


def main():
    for t in TEMPLATES:
        dest = os.path.join(TEMPLATE_DIR, t['docxName'])
        doc_xml = build_document_xml(t)
        with zipfile.ZipFile(dest, 'w', compression=zipfile.ZIP_DEFLATED) as zf:
            zf.writestr('[Content_Types].xml', CONTENT_TYPES_XML)
            zf.writestr('_rels/.rels', RELS_XML)
            zf.writestr('word/document.xml', doc_xml)
        size_kb = max(1, round(os.path.getsize(dest) / 1024))
        print(f"Generated: {t['docxName']} ({os.path.getsize(dest)} bytes, {size_kb} KB)")


if __name__ == '__main__':
    main()
