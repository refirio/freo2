<?php

/*******************************************************************************

 Functions for File

*******************************************************************************/

/**
 * Get the file information.
 *
 * @param string $file
 *
 * @return array
 */
function file_info($file)
{
    if (regexp_match('\.(gif|jpeg|jpg|jpe|png)$', $file)) {
        list($width, $height) = getimagesize($file);
    } else {
        $width  = 0;
        $height = 0;
    }

    $size = filesize($file);

    return array($width, $height, $size);
}

/**
 * Get the file mimetype.
 *
 * @param string $file
 *
 * @return string
 */
function file_mimetype($file)
{
    $mime_content_types = array(
        'ez'        => 'application/andrew-inset',
        'atom'      => 'application/atom+xml',
        'atomcat'   => 'application/atomcat+xml',
        'atomsvc'   => 'application/atomsvc+xml',
        'ccxml'     => 'application/ccxml+xml',
        'davmount'  => 'application/davmount+xml',
        'ecma'      => 'application/ecmascript',
        'pfr'       => 'application/font-tdpfr',
        'stk'       => 'application/hyperstudio',
        'js'        => 'application/javascript',
        'json'      => 'application/json',
        'hqx'       => 'application/mac-binhex40',
        'cpt'       => 'application/mac-compactpro',
        'mrc'       => 'application/marc',
        'ma'        => 'application/mathematica',
        'nb'        => 'application/mathematica',
        'mb'        => 'application/mathematica',
        'mathml'    => 'application/mathml+xml',
        'mbox'      => 'application/mbox',
        'mscml'     => 'application/mediaservercontrol+xml',
        'mp4s'      => 'application/mp4',
        'doc'       => 'application/msword',
        'dot'       => 'application/msword',
        'mxf'       => 'application/mxf',
        'bin'       => 'application/octet-stream',
        'dms'       => 'application/octet-stream',
        'lha'       => 'application/octet-stream',
        'lzh'       => 'application/octet-stream',
        'class'     => 'application/octet-stream',
        'so'        => 'application/octet-stream',
        'iso'       => 'application/octet-stream',
        'dmg'       => 'application/octet-stream',
        'dist'      => 'application/octet-stream',
        'distz'     => 'application/octet-stream',
        'pkg'       => 'application/octet-stream',
        'bpk'       => 'application/octet-stream',
        'dump'      => 'application/octet-stream',
        'elc'       => 'application/octet-stream',
        'oda'       => 'application/oda',
        'ogg'       => 'application/ogg',
        'pdf'       => 'application/pdf',
        'pgp'       => 'application/pgp-encrypted',
        'asc'       => 'application/pgp-signature',
        'sig'       => 'application/pgp-signature',
        'prf'       => 'application/pics-rules',
        'p10'       => 'application/pkcs10',
        'p7m'       => 'application/pkcs7-mime',
        'p7c'       => 'application/pkcs7-mime',
        'p7s'       => 'application/pkcs7-signature',
        'cer'       => 'application/pkix-cert',
        'crl'       => 'application/pkix-crl',
        'pkipath'   => 'application/pkix-pkipath',
        'pki'       => 'application/pkixcmp',
        'pls'       => 'application/pls+xml',
        'ai'        => 'application/postscript',
        'eps'       => 'application/postscript',
        'ps'        => 'application/postscript',
        'cww'       => 'application/prs.cww',
        'rdf'       => 'application/rdf+xml',
        'rif'       => 'application/reginfo+xml',
        'rnc'       => 'application/relax-ng-compact-syntax',
        'rl'        => 'application/resource-lists+xml',
        'rs'        => 'application/rls-services+xml',
        'rsd'       => 'application/rsd+xml',
        'rss'       => 'application/rss+xml',
        'rtf'       => 'application/rtf',
        'sbml'      => 'application/sbml+xml',
        'scq'       => 'application/scvp-cv-request',
        'scs'       => 'application/scvp-cv-response',
        'spq'       => 'application/scvp-vp-request',
        'spp'       => 'application/scvp-vp-response',
        'sdp'       => 'application/sdp',
        'setpay'    => 'application/set-payment-initiation',
        'setreg'    => 'application/set-registration-initiation',
        'shf'       => 'application/shf+xml',
        'smi'       => 'application/smil+xml',
        'smil'      => 'application/smil+xml',
        'rq'        => 'application/sparql-query',
        'srx'       => 'application/sparql-results+xml',
        'gram'      => 'application/srgs',
        'grxml'     => 'application/srgs+xml',
        'ssml'      => 'application/ssml+xml',
        'plb'       => 'application/vnd.3gpp.pic-bw-large',
        'psb'       => 'application/vnd.3gpp.pic-bw-small',
        'pvb'       => 'application/vnd.3gpp.pic-bw-var',
        'tcap'      => 'application/vnd.3gpp2.tcap',
        'pwn'       => 'application/vnd.3m.post-it-notes',
        'aso'       => 'application/vnd.accpac.simply.aso',
        'imp'       => 'application/vnd.accpac.simply.imp',
        'acu'       => 'application/vnd.acucobol',
        'atc'       => 'application/vnd.acucorp',
        'acutc'     => 'application/vnd.acucorp',
        'xdp'       => 'application/vnd.adobe.xdp+xml',
        'xfdf'      => 'application/vnd.adobe.xfdf',
        'ami'       => 'application/vnd.amiga.ami',
        'cii'       => 'application/vnd.anser-web-certificate-issue-initiation',
        'fti'       => 'application/vnd.anser-web-funds-transfer-initiation',
        'atx'       => 'application/vnd.antix.game-component',
        'mpkg'      => 'application/vnd.apple.installer+xml',
        'aep'       => 'application/vnd.audiograph',
        'mpm'       => 'application/vnd.blueice.multipass',
        'bmi'       => 'application/vnd.bmi',
        'rep'       => 'application/vnd.businessobjects',
        'cdxml'     => 'application/vnd.chemdraw+xml',
        'mmd'       => 'application/vnd.chipnuts.karaoke-mmd',
        'cdy'       => 'application/vnd.cinderella',
        'cla'       => 'application/vnd.claymore',
        'c4g'       => 'application/vnd.clonk.c4group',
        'c4d'       => 'application/vnd.clonk.c4group',
        'c4f'       => 'application/vnd.clonk.c4group',
        'c4p'       => 'application/vnd.clonk.c4group',
        'c4u'       => 'application/vnd.clonk.c4group',
        'csp'       => 'application/vnd.commonspace',
        'cst'       => 'application/vnd.commonspace',
        'cdbcmsg'   => 'application/vnd.contact.cmsg',
        'cmc'       => 'application/vnd.cosmocaller',
        'clkx'      => 'application/vnd.crick.clicker',
        'clkk'      => 'application/vnd.crick.clicker.keyboard',
        'clkp'      => 'application/vnd.crick.clicker.palette',
        'clkt'      => 'application/vnd.crick.clicker.template',
        'clkw'      => 'application/vnd.crick.clicker.wordbank',
        'wbs'       => 'application/vnd.criticaltools.wbs+xml',
        'pml'       => 'application/vnd.ctc-posml',
        'ppd'       => 'application/vnd.cups-ppd',
        'curl'      => 'application/vnd.curl',
        'rdz'       => 'application/vnd.data-vision.rdz',
        'fe_launch' => 'application/vnd.denovo.fcselayout-link',
        'dna'       => 'application/vnd.dna',
        'mlp'       => 'application/vnd.dolby.mlp',
        'dpg'       => 'application/vnd.dpgraph',
        'dfac'      => 'application/vnd.dreamfactory',
        'mag'       => 'application/vnd.ecowin.chart',
        'nml'       => 'application/vnd.enliven',
        'esf'       => 'application/vnd.epson.esf',
        'msf'       => 'application/vnd.epson.msf',
        'qam'       => 'application/vnd.epson.quickanime',
        'slt'       => 'application/vnd.epson.salt',
        'ssf'       => 'application/vnd.epson.ssf',
        'es3'       => 'application/vnd.eszigno3+xml',
        'et3'       => 'application/vnd.eszigno3+xml',
        'ez2'       => 'application/vnd.ezpix-album',
        'ez3'       => 'application/vnd.ezpix-package',
        'fdf'       => 'application/vnd.fdf',
        'gph'       => 'application/vnd.flographit',
        'ftc'       => 'application/vnd.fluxtime.clip',
        'fm'        => 'application/vnd.framemaker',
        'frame'     => 'application/vnd.framemaker',
        'maker'     => 'application/vnd.framemaker',
        'fnc'       => 'application/vnd.frogans.fnc',
        'ltf'       => 'application/vnd.frogans.ltf',
        'fsc'       => 'application/vnd.fsc.weblaunch',
        'oas'       => 'application/vnd.fujitsu.oasys',
        'oa2'       => 'application/vnd.fujitsu.oasys2',
        'oa3'       => 'application/vnd.fujitsu.oasys3',
        'fg5'       => 'application/vnd.fujitsu.oasysgp',
        'bh2'       => 'application/vnd.fujitsu.oasysprs',
        'ddd'       => 'application/vnd.fujixerox.ddd',
        'xdw'       => 'application/vnd.fujixerox.docuworks',
        'xbd'       => 'application/vnd.fujixerox.docuworks.binder',
        'fzs'       => 'application/vnd.fuzzysheet',
        'txd'       => 'application/vnd.genomatix.tuxedo',
        'kml'       => 'application/vnd.google-earth.kml+xml',
        'kmz'       => 'application/vnd.google-earth.kmz',
        'gqf'       => 'application/vnd.grafeq',
        'gqs'       => 'application/vnd.grafeq',
        'gac'       => 'application/vnd.groove-account',
        'ghf'       => 'application/vnd.groove-help',
        'gim'       => 'application/vnd.groove-identity-message',
        'grv'       => 'application/vnd.groove-injector',
        'gtm'       => 'application/vnd.groove-tool-message',
        'tpl'       => 'application/vnd.groove-tool-template',
        'vcg'       => 'application/vnd.groove-vcard',
        'zmm'       => 'application/vnd.handheld-entertainment+xml',
        'hbci'      => 'application/vnd.hbci',
        'les'       => 'application/vnd.hhe.lesson-player',
        'hpgl'      => 'application/vnd.hp-hpgl',
        'hpid'      => 'application/vnd.hp-hpid',
        'hps'       => 'application/vnd.hp-hps',
        'jlt'       => 'application/vnd.hp-jlyt',
        'pcl'       => 'application/vnd.hp-pcl',
        'pclxl'     => 'application/vnd.hp-pclxl',
        'x3d'       => 'application/vnd.hzn-3d-crossword',
        'mpy'       => 'application/vnd.ibm.minipay',
        'afp'       => 'application/vnd.ibm.modcap',
        'listafp'   => 'application/vnd.ibm.modcap',
        'list3820'  => 'application/vnd.ibm.modcap',
        'irm'       => 'application/vnd.ibm.rights-management',
        'sc'        => 'application/vnd.ibm.secure-container',
        'igl'       => 'application/vnd.igloader',
        'ivp'       => 'application/vnd.immervision-ivp',
        'ivu'       => 'application/vnd.immervision-ivu',
        'xpw'       => 'application/vnd.intercon.formnet',
        'xpx'       => 'application/vnd.intercon.formnet',
        'qbo'       => 'application/vnd.intu.qbo',
        'qfx'       => 'application/vnd.intu.qfx',
        'rcprofile' => 'application/vnd.ipunplugged.rcprofile',
        'irp'       => 'application/vnd.irepository.package+xml',
        'xpr'       => 'application/vnd.is-xpr',
        'jam'       => 'application/vnd.jam',
        'rms'       => 'application/vnd.jcp.javame.midlet-rms',
        'jisp'      => 'application/vnd.jisp',
        'joda'      => 'application/vnd.joost.joda-archive',
        'ktz'       => 'application/vnd.kahootz',
        'ktr'       => 'application/vnd.kahootz',
        'karbon'    => 'application/vnd.kde.karbon',
        'chrt'      => 'application/vnd.kde.kchart',
        'kfo'       => 'application/vnd.kde.kformula',
        'flw'       => 'application/vnd.kde.kivio',
        'kon'       => 'application/vnd.kde.kontour',
        'kpr'       => 'application/vnd.kde.kpresenter',
        'kpt'       => 'application/vnd.kde.kpresenter',
        'ksp'       => 'application/vnd.kde.kspread',
        'kwd'       => 'application/vnd.kde.kword',
        'kwt'       => 'application/vnd.kde.kword',
        'htke'      => 'application/vnd.kenameaapp',
        'kia'       => 'application/vnd.kidspiration',
        'kne'       => 'application/vnd.kinar',
        'knp'       => 'application/vnd.kinar',
        'skp'       => 'application/vnd.koan',
        'skd'       => 'application/vnd.koan',
        'skt'       => 'application/vnd.koan',
        'skm'       => 'application/vnd.koan',
        'lbd'       => 'application/vnd.llamagraphics.life-balance.desktop',
        'lbe'       => 'application/vnd.llamagraphics.life-balance.exchange+xml',
        '123'       => 'application/vnd.lotus-1-2-3',
        'apr'       => 'application/vnd.lotus-approach',
        'pre'       => 'application/vnd.lotus-freelance',
        'nsf'       => 'application/vnd.lotus-notes',
        'org'       => 'application/vnd.lotus-organizer',
        'scm'       => 'application/vnd.lotus-screencam',
        'lwp'       => 'application/vnd.lotus-wordpro',
        'portpkg'   => 'application/vnd.macports.portpkg',
        'mcd'       => 'application/vnd.mcd',
        'mc1'       => 'application/vnd.medcalcdata',
        'cdkey'     => 'application/vnd.mediastation.cdkey',
        'mwf'       => 'application/vnd.mfer',
        'mfm'       => 'application/vnd.mfmp',
        'flo'       => 'application/vnd.micrografx.flo',
        'igx'       => 'application/vnd.micrografx.igx',
        'mif'       => 'application/vnd.mif',
        'daf'       => 'application/vnd.mobius.daf',
        'dis'       => 'application/vnd.mobius.dis',
        'mbk'       => 'application/vnd.mobius.mbk',
        'mqy'       => 'application/vnd.mobius.mqy',
        'msl'       => 'application/vnd.mobius.msl',
        'plc'       => 'application/vnd.mobius.plc',
        'txf'       => 'application/vnd.mobius.txf',
        'mpn'       => 'application/vnd.mophun.application',
        'mpc'       => 'application/vnd.mophun.certificate',
        'xul'       => 'application/vnd.mozilla.xul+xml',
        'cil'       => 'application/vnd.ms-artgalry',
        'asf'       => 'application/vnd.ms-asf',
        'cab'       => 'application/vnd.ms-cab-compressed',
        'xls'       => 'application/vnd.ms-excel',
        'xlm'       => 'application/vnd.ms-excel',
        'xla'       => 'application/vnd.ms-excel',
        'xlc'       => 'application/vnd.ms-excel',
        'xlt'       => 'application/vnd.ms-excel',
        'xlw'       => 'application/vnd.ms-excel',
        'eot'       => 'application/vnd.ms-fontobject',
        'chm'       => 'application/vnd.ms-htmlhelp',
        'ims'       => 'application/vnd.ms-ims',
        'lrm'       => 'application/vnd.ms-lrm',
        'ppt'       => 'application/vnd.ms-powerpoint',
        'pps'       => 'application/vnd.ms-powerpoint',
        'pot'       => 'application/vnd.ms-powerpoint',
        'mpp'       => 'application/vnd.ms-project',
        'mpt'       => 'application/vnd.ms-project',
        'wps'       => 'application/vnd.ms-works',
        'wks'       => 'application/vnd.ms-works',
        'wcm'       => 'application/vnd.ms-works',
        'wdb'       => 'application/vnd.ms-works',
        'wpl'       => 'application/vnd.ms-wpl',
        'xps'       => 'application/vnd.ms-xpsdocument',
        'mseq'      => 'application/vnd.mseq',
        'mus'       => 'application/vnd.musician',
        'msty'      => 'application/vnd.muvee.style',
        'nlu'       => 'application/vnd.neurolanguage.nlu',
        'nnd'       => 'application/vnd.noblenet-directory',
        'nns'       => 'application/vnd.noblenet-sealer',
        'nnw'       => 'application/vnd.noblenet-web',
        'ngdat'     => 'application/vnd.nokia.n-gage.data',
        'n-gage'    => 'application/vnd.nokia.n-gage.symbian.install',
        'rpst'      => 'application/vnd.nokia.radio-preset',
        'rpss'      => 'application/vnd.nokia.radio-presets',
        'edm'       => 'application/vnd.novadigm.edm',
        'edx'       => 'application/vnd.novadigm.edx',
        'ext'       => 'application/vnd.novadigm.ext',
        'odc'       => 'application/vnd.oasis.opendocument.chart',
        'otc'       => 'application/vnd.oasis.opendocument.chart-template',
        'odf'       => 'application/vnd.oasis.opendocument.formula',
        'otf'       => 'application/vnd.oasis.opendocument.formula-template',
        'odg'       => 'application/vnd.oasis.opendocument.graphics',
        'otg'       => 'application/vnd.oasis.opendocument.graphics-template',
        'odi'       => 'application/vnd.oasis.opendocument.image',
        'oti'       => 'application/vnd.oasis.opendocument.image-template',
        'odp'       => 'application/vnd.oasis.opendocument.presentation',
        'otp'       => 'application/vnd.oasis.opendocument.presentation-template',
        'ods'       => 'application/vnd.oasis.opendocument.spreadsheet',
        'ots'       => 'application/vnd.oasis.opendocument.spreadsheet-template',
        'odt'       => 'application/vnd.oasis.opendocument.text',
        'otm'       => 'application/vnd.oasis.opendocument.text-master',
        'ott'       => 'application/vnd.oasis.opendocument.text-template',
        'oth'       => 'application/vnd.oasis.opendocument.text-web',
        'xo'        => 'application/vnd.olpc-sugar',
        'dd2'       => 'application/vnd.oma.dd2+xml',
        'oxt'       => 'application/vnd.openofficeorg.extension',
        'dp'        => 'application/vnd.osgi.dp',
        'prc'       => 'application/vnd.palm',
        'pdb'       => 'application/vnd.palm',
        'pqa'       => 'application/vnd.palm',
        'oprc'      => 'application/vnd.palm',
        'str'       => 'application/vnd.pg.format',
        'ei6'       => 'application/vnd.pg.osasli',
        'efif'      => 'application/vnd.picsel',
        'plf'       => 'application/vnd.pocketlearn',
        'pbd'       => 'application/vnd.powerbuilder6',
        'box'       => 'application/vnd.previewsystems.box',
        'mgz'       => 'application/vnd.proteus.magazine',
        'qps'       => 'application/vnd.publishare-delta-tree',
        'ptid'      => 'application/vnd.pvi.ptid1',
        'qxd'       => 'application/vnd.quark.quarkxpress',
        'qxt'       => 'application/vnd.quark.quarkxpress',
        'qwd'       => 'application/vnd.quark.quarkxpress',
        'qwt'       => 'application/vnd.quark.quarkxpress',
        'qxl'       => 'application/vnd.quark.quarkxpress',
        'qxb'       => 'application/vnd.quark.quarkxpress',
        'mxl'       => 'application/vnd.recordare.musicxml',
        'rm'        => 'application/vnd.rn-realmedia',
        'see'       => 'application/vnd.seemail',
        'sema'      => 'application/vnd.sema',
        'semd'      => 'application/vnd.semd',
        'semf'      => 'application/vnd.semf',
        'ifm'       => 'application/vnd.shana.informed.formdata',
        'itp'       => 'application/vnd.shana.informed.formtemplate',
        'iif'       => 'application/vnd.shana.informed.interchange',
        'ipk'       => 'application/vnd.shana.informed.package',
        'twd'       => 'application/vnd.simtech-mindmapper',
        'twds'      => 'application/vnd.simtech-mindmapper',
        'mmf'       => 'application/vnd.smaf',
        'sdkm'      => 'application/vnd.solent.sdkm+xml',
        'sdkd'      => 'application/vnd.solent.sdkm+xml',
        'dxp'       => 'application/vnd.spotfire.dxp',
        'sfs'       => 'application/vnd.spotfire.sfs',
        'sus'       => 'application/vnd.sus-calendar',
        'susp'      => 'application/vnd.sus-calendar',
        'svd'       => 'application/vnd.svd',
        'xsm'       => 'application/vnd.syncml+xml',
        'bdm'       => 'application/vnd.syncml.dm+wbxml',
        'xdm'       => 'application/vnd.syncml.dm+xml',
        'tao'       => 'application/vnd.tao.intent-module-archive',
        'tmo'       => 'application/vnd.tmobile-livetv',
        'tpt'       => 'application/vnd.trid.tpt',
        'mxs'       => 'application/vnd.triscape.mxs',
        'tra'       => 'application/vnd.trueapp',
        'ufd'       => 'application/vnd.ufdl',
        'ufdl'      => 'application/vnd.ufdl',
        'utz'       => 'application/vnd.uiq.theme',
        'umj'       => 'application/vnd.umajin',
        'unityweb'  => 'application/vnd.unity',
        'uoml'      => 'application/vnd.uoml+xml',
        'vcx'       => 'application/vnd.vcx',
        'vsd'       => 'application/vnd.visio',
        'vst'       => 'application/vnd.visio',
        'vss'       => 'application/vnd.visio',
        'vsw'       => 'application/vnd.visio',
        'vis'       => 'application/vnd.visionary',
        'vsf'       => 'application/vnd.vsf',
        'wbxml'     => 'application/vnd.wap.wbxml',
        'wmlc'      => 'application/vnd.wap.wmlc',
        'wmlsc'     => 'application/vnd.wap.wmlscriptc',
        'wtb'       => 'application/vnd.webturbo',
        'wpd'       => 'application/vnd.wordperfect',
        'wqd'       => 'application/vnd.wqd',
        'stf'       => 'application/vnd.wt.stf',
        'xar'       => 'application/vnd.xara',
        'xfdl'      => 'application/vnd.xfdl',
        'hvd'       => 'application/vnd.yamaha.hv-dic',
        'hvs'       => 'application/vnd.yamaha.hv-script',
        'hvp'       => 'application/vnd.yamaha.hv-voice',
        'saf'       => 'application/vnd.yamaha.smaf-audio',
        'spf'       => 'application/vnd.yamaha.smaf-phrase',
        'cmp'       => 'application/vnd.yellowriver-custom-menu',
        'zaz'       => 'application/vnd.zzazz.deck+xml',
        'vxml'      => 'application/voicexml+xml',
        'hlp'       => 'application/winhlp',
        'wsdl'      => 'application/wsdl+xml',
        'wspolicy'  => 'application/wspolicy+xml',
        'ace'       => 'application/x-ace-compressed',
        'bcpio'     => 'application/x-bcpio',
        'torrent'   => 'application/x-bittorrent',
        'bz'        => 'application/x-bzip',
        'bz2'       => 'application/x-bzip2',
        'boz'       => 'application/x-bzip2',
        'vcd'       => 'application/x-cdlink',
        'chat'      => 'application/x-chat',
        'pgn'       => 'application/x-chess-pgn',
        'cpio'      => 'application/x-cpio',
        'csh'       => 'application/x-csh',
        'dcr'       => 'application/x-director',
        'dir'       => 'application/x-director',
        'dxr'       => 'application/x-director',
        'fgd'       => 'application/x-director',
        'dvi'       => 'application/x-dvi',
        'spl'       => 'application/x-futuresplash',
        'gtar'      => 'application/x-gtar',
        'hdf'       => 'application/x-hdf',
        'latex'     => 'application/x-latex',
        'wmd'       => 'application/x-ms-wmd',
        'wmz'       => 'application/x-ms-wmz',
        'mdb'       => 'application/x-msaccess',
        'obd'       => 'application/x-msbinder',
        'crd'       => 'application/x-mscardfile',
        'clp'       => 'application/x-msclip',
        'exe'       => 'application/x-msdownload',
        'dll'       => 'application/x-msdownload',
        'com'       => 'application/x-msdownload',
        'bat'       => 'application/x-msdownload',
        'msi'       => 'application/x-msdownload',
        'mvb'       => 'application/x-msmediaview',
        'm13'       => 'application/x-msmediaview',
        'm14'       => 'application/x-msmediaview',
        'wmf'       => 'application/x-msmetafile',
        'mny'       => 'application/x-msmoney',
        'pub'       => 'application/x-mspublisher',
        'scd'       => 'application/x-msschedule',
        'trm'       => 'application/x-msterminal',
        'wri'       => 'application/x-mswrite',
        'nc'        => 'application/x-netcdf',
        'cdf'       => 'application/x-netcdf',
        'p12'       => 'application/x-pkcs12',
        'pfx'       => 'application/x-pkcs12',
        'p7b'       => 'application/x-pkcs7-certificates',
        'spc'       => 'application/x-pkcs7-certificates',
        'p7r'       => 'application/x-pkcs7-certreqresp',
        'rar'       => 'application/x-rar-compressed',
        'sh'        => 'application/x-sh',
        'shar'      => 'application/x-shar',
        'swf'       => 'application/x-shockwave-flash',
        'sit'       => 'application/x-stuffit',
        'sitx'      => 'application/x-stuffitx',
        'sv4cpio'   => 'application/x-sv4cpio',
        'sv4crc'    => 'application/x-sv4crc',
        'tar'       => 'application/x-tar',
        'tcl'       => 'application/x-tcl',
        'tex'       => 'application/x-tex',
        'texinfo'   => 'application/x-texinfo',
        'texi'      => 'application/x-texinfo',
        'ustar'     => 'application/x-ustar',
        'src'       => 'application/x-wais-source',
        'der'       => 'application/x-x509-ca-cert',
        'crt'       => 'application/x-x509-ca-cert',
        'xenc'      => 'application/xenc+xml',
        'xhtml'     => 'application/xhtml+xml',
        'xht'       => 'application/xhtml+xml',
        'xml'       => 'application/xml',
        'xsl'       => 'application/xml',
        'dtd'       => 'application/xml-dtd',
        'xop'       => 'application/xop+xml',
        'xslt'      => 'application/xslt+xml',
        'xspf'      => 'application/xspf+xml',
        'mxml'      => 'application/xv+xml',
        'xhvml'     => 'application/xv+xml',
        'xvml'      => 'application/xv+xml',
        'xvm'       => 'application/xv+xml',
        'zip'       => 'application/zip',
        'au'        => 'audio/basic',
        'snd'       => 'audio/basic',
        'mid'       => 'audio/midi',
        'midi'      => 'audio/midi',
        'kar'       => 'audio/midi',
        'rmi'       => 'audio/midi',
        'mp4a'      => 'audio/mp4',
        'mpga'      => 'audio/mpeg',
        'mp2'       => 'audio/mpeg',
        'mp2a'      => 'audio/mpeg',
        'mp3'       => 'audio/mpeg',
        'm2a'       => 'audio/mpeg',
        'm3a'       => 'audio/mpeg',
        'eol'       => 'audio/vnd.digital-winds',
        'lvp'       => 'audio/vnd.lucent.voice',
        'ecelp4800' => 'audio/vnd.nuera.ecelp4800',
        'ecelp7470' => 'audio/vnd.nuera.ecelp7470',
        'ecelp9600' => 'audio/vnd.nuera.ecelp9600',
        'wav'       => 'audio/wav',
        'aif'       => 'audio/x-aiff',
        'aiff'      => 'audio/x-aiff',
        'aifc'      => 'audio/x-aiff',
        'm3u'       => 'audio/x-mpegurl',
        'wax'       => 'audio/x-ms-wax',
        'wma'       => 'audio/x-ms-wma',
        'ram'       => 'audio/x-pn-realaudio',
        'ra'        => 'audio/x-pn-realaudio',
        'rmp'       => 'audio/x-pn-realaudio-plugin',
        'wav'       => 'audio/x-wav',
        'cdx'       => 'chemical/x-cdx',
        'cif'       => 'chemical/x-cif',
        'cmdf'      => 'chemical/x-cmdf',
        'cml'       => 'chemical/x-cml',
        'csml'      => 'chemical/x-csml',
        'pdb'       => 'chemical/x-pdb',
        'xyz'       => 'chemical/x-xyz',
        'bmp'       => 'image/bmp',
        'cgm'       => 'image/cgm',
        'g3'        => 'image/g3fax',
        'gif'       => 'image/gif',
        'ief'       => 'image/ief',
        'jpeg'      => 'image/jpeg',
        'jpg'       => 'image/jpeg',
        'jpe'       => 'image/jpeg',
        'png'       => 'image/png',
        'btif'      => 'image/prs.btif',
        'svg'       => 'image/svg+xml',
        'svgz'      => 'image/svg+xml',
        'tiff'      => 'image/tiff',
        'tif'       => 'image/tiff',
        'psd'       => 'image/vnd.adobe.photoshop',
        'djvu'      => 'image/vnd.djvu',
        'djv'       => 'image/vnd.djvu',
        'dwg'       => 'image/vnd.dwg',
        'dxf'       => 'image/vnd.dxf',
        'fbs'       => 'image/vnd.fastbidsheet',
        'fpx'       => 'image/vnd.fpx',
        'fst'       => 'image/vnd.fst',
        'mmr'       => 'image/vnd.fujixerox.edmics-mmr',
        'rlc'       => 'image/vnd.fujixerox.edmics-rlc',
        'mdi'       => 'image/vnd.ms-modi',
        'npx'       => 'image/vnd.net-fpx',
        'wbmp'      => 'image/vnd.wap.wbmp',
        'xif'       => 'image/vnd.xiff',
        'ras'       => 'image/x-cmu-raster',
        'cmx'       => 'image/x-cmx',
        'ico'       => 'image/x-icon',
        'pcx'       => 'image/x-pcx',
        'pic'       => 'image/x-pict',
        'pct'       => 'image/x-pict',
        'pnm'       => 'image/x-portable-anymap',
        'pbm'       => 'image/x-portable-bitmap',
        'pgm'       => 'image/x-portable-graymap',
        'ppm'       => 'image/x-portable-pixmap',
        'rgb'       => 'image/x-rgb',
        'xbm'       => 'image/x-xbitmap',
        'xpm'       => 'image/x-xpixmap',
        'xwd'       => 'image/x-xwindowdump',
        'eml'       => 'message/rfc822',
        'mime'      => 'message/rfc822',
        'igs'       => 'model/iges',
        'iges'      => 'model/iges',
        'msh'       => 'model/mesh',
        'mesh'      => 'model/mesh',
        'silo'      => 'model/mesh',
        'dwf'       => 'model/vnd.dwf',
        'gdl'       => 'model/vnd.gdl',
        'gtw'       => 'model/vnd.gtw',
        'mts'       => 'model/vnd.mts',
        'vtu'       => 'model/vnd.vtu',
        'wrl'       => 'model/vrml',
        'vrml'      => 'model/vrml',
        'ics'       => 'text/calendar',
        'ifb'       => 'text/calendar',
        'css'       => 'text/css',
        'csv'       => 'text/csv',
        'html'      => 'text/html',
        'htm'       => 'text/html',
        'txt'       => 'text/plain',
        'text'      => 'text/plain',
        'conf'      => 'text/plain',
        'def'       => 'text/plain',
        'list'      => 'text/plain',
        'log'       => 'text/plain',
        'in'        => 'text/plain',
        'dsc'       => 'text/prs.lines.tag',
        'rtx'       => 'text/richtext',
        'sgml'      => 'text/sgml',
        'sgm'       => 'text/sgml',
        'tsv'       => 'text/tab-separated-values',
        't'         => 'text/troff',
        'tr'        => 'text/troff',
        'roff'      => 'text/troff',
        'man'       => 'text/troff',
        'me'        => 'text/troff',
        'ms'        => 'text/troff',
        'uri'       => 'text/uri-list',
        'uris'      => 'text/uri-list',
        'urls'      => 'text/uri-list',
        'fly'       => 'text/vnd.fly',
        'flx'       => 'text/vnd.fmi.flexstor',
        '3dml'      => 'text/vnd.in3d.3dml',
        'spot'      => 'text/vnd.in3d.spot',
        'jad'       => 'text/vnd.sun.j2me.app-descriptor',
        'wml'       => 'text/vnd.wap.wml',
        'wmls'      => 'text/vnd.wap.wmlscript',
        's'         => 'text/x-asm',
        'asm'       => 'text/x-asm',
        'c'         => 'text/x-c',
        'cc'        => 'text/x-c',
        'cxx'       => 'text/x-c',
        'cpp'       => 'text/x-c',
        'h'         => 'text/x-c',
        'hh'        => 'text/x-c',
        'dic'       => 'text/x-c',
        'f'         => 'text/x-fortran',
        'for'       => 'text/x-fortran',
        'f77'       => 'text/x-fortran',
        'f90'       => 'text/x-fortran',
        'p'         => 'text/x-pascal',
        'pas'       => 'text/x-pascal',
        'java'      => 'text/x-java-source',
        'etx'       => 'text/x-setext',
        'uu'        => 'text/x-uuencode',
        'vcs'       => 'text/x-vcalendar',
        'vcf'       => 'text/x-vcard',
        '3gp'       => 'video/3gpp',
        '3g2'       => 'video/3gpp2',
        'h261'      => 'video/h261',
        'h263'      => 'video/h263',
        'h264'      => 'video/h264',
        'jpgv'      => 'video/jpeg',
        'jpm'       => 'video/jpm',
        'jpgm'      => 'video/jpm',
        'mj2'       => 'video/mj2',
        'mjp2'      => 'video/mj2',
        'mp4'       => 'video/mp4',
        'mp4v'      => 'video/mp4',
        'mpg4'      => 'video/mp4',
        'mpeg'      => 'video/mpeg',
        'mpg'       => 'video/mpeg',
        'mpe'       => 'video/mpeg',
        'm1v'       => 'video/mpeg',
        'm2v'       => 'video/mpeg',
        'qt'        => 'video/quicktime',
        'mov'       => 'video/quicktime',
        'fvt'       => 'video/vnd.fvt',
        'mxu'       => 'video/vnd.mpegurl',
        'm4u'       => 'video/vnd.mpegurl',
        'viv'       => 'video/vnd.vivo',
        'fli'       => 'video/x-fli',
        'asf'       => 'video/x-ms-asf',
        'asx'       => 'video/x-ms-asf',
        'wm'        => 'video/x-ms-wm',
        'wmv'       => 'video/x-ms-wmv',
        'wmx'       => 'video/x-ms-wmx',
        'wvx'       => 'video/x-ms-wvx',
        'avi'       => 'video/x-msvideo',
        'movie'     => 'video/x-sgi-movie',
        'ice'       => 'x-conference/x-cooltalk',
    );

    $info = pathinfo($file);

    if (isset($info['extension']) && isset($mime_content_types[$info['extension']])) {
        return $mime_content_types[$info['extension']];
    } else {
        return 'text/plain';
    }
}

/**
 * Get the Exif orientation of the file.
 *
 * @param string $file
 *
 * @return int
 */
function file_orientation($file)
{
    if (!regexp_match('\.(jpeg|jpg|jpe)$', $file) || !function_exists('exif_read_data')) {
        return 1;
    }

    $exif = @exif_read_data($file);
    if (!is_array($exif) || !isset($exif['Orientation'])) {
        return 1;
    }

    $orientation = (int) $exif['Orientation'];
    if ($orientation < 1 || $orientation > 8) {
        return 1;
    }

    return $orientation;
}

/**
 * Resize the file.
 *
 * @param string $original
 * @param string $output
 * @param int    $output_width
 * @param int    $output_height
 * @param int    $quality
 *
 * @return bool
 */
function file_resize($original, $output, $output_width, $output_height, $quality = 80)
{
    if (!regexp_match('\.(gif|jpeg|jpg|jpe|png)$', $original)) {
        return true;
    }

    list($original_width, $original_height) = file_info($original);

    $orientation = file_orientation($original);
    if ($orientation > 1 && (!function_exists('imagerotate') || !function_exists('imageflip'))) {
        $orientation = 1;
    }
    if ($orientation >= 5) {
        $limit_width  = $output_height;
        $limit_height = $output_width;
    } else {
        $limit_width  = $output_width;
        $limit_height = $output_height;
    }

    if ($original_width > $limit_width) {
        $width  = $limit_width;
        $height = ($width / $original_width) * $original_height;
    } else {
        $width  = $original_width;
        $height = $original_height;
    }
    if ($height > $limit_height) {
        $width  = ($limit_height / $height) * $width;
        $height = $limit_height;
    }
    $width  = max(1, (int) round($width));
    $height = max(1, (int) round($height));

    if ($original_width === $width && $original_height === $height && $output === null) {
        header('Content-type: ' . file_mimetype($original));
        readfile($original);

        return true;
    }

    if (regexp_match('\.gif$', $original)) {
        $functions = array('imagecreatefromgif', 'imagegif');
    } elseif (regexp_match('\.(jpeg|jpg|jpe)$', $original)) {
        $functions = array('imagecreatefromjpeg', 'imagejpeg');
    } else {
        $functions = array('imagecreatefrompng', 'imagepng');
    }
    foreach (array_merge(array('imagecreatetruecolor', 'imagecopyresampled'), $functions) as $function) {
        if (!function_exists($function)) {
            return false;
        }
    }

    if (regexp_match('\.gif$', $original)) {
        $file    = imagecreatefromgif($original);
        $bgcolor = imagecolorallocatealpha($file, 0, 0, 0, 127);
    } elseif (regexp_match('\.(jpeg|jpg|jpe)$', $original)) {
        $file    = imagecreatefromjpeg($original);
        $bgcolor = false;
    } elseif (regexp_match('\.png$', $original)) {
        $file    = imagecreatefrompng($original);
        $bgcolor = imagecolorallocatealpha($file, 0, 0, 0, 127);
    } else {
        $file    = false;
        $bgcolor = false;
    }
    if ($file === false) {
        return false;
    }

    $thumbnail = imagecreatetruecolor($width, $height);
    if ($thumbnail === false) {
        return false;
    }

    if (regexp_match('\.gif$', $original)) {
        imagefill($thumbnail, 0, 0, $bgcolor);
        imagecolortransparent($thumbnail, $bgcolor);
    } elseif (regexp_match('\.png$', $original)) {
        imagefill($thumbnail, 0, 0, $bgcolor);
        imagealphablending($thumbnail, false);
        imagesavealpha($thumbnail, true);
        imagecolortransparent($thumbnail, $bgcolor);
    }

    $result = imagecopyresampled($thumbnail, $file, 0, 0, 0, 0, $width, $height, $original_width, $original_height);
    if ($result === false) {
        return false;
    }

    if ($orientation > 1) {
        if ($orientation === 3) {
            $rotated = imagerotate($thumbnail, 180, 0);
        } elseif ($orientation === 5 || $orientation === 6) {
            $rotated = imagerotate($thumbnail, -90, 0);
        } elseif ($orientation === 7 || $orientation === 8) {
            $rotated = imagerotate($thumbnail, 90, 0);
        } else {
            $rotated = $thumbnail;
        }
        if ($rotated === false) {
            return false;
        }
        $thumbnail = $rotated;

        if ($orientation === 2 || $orientation === 5 || $orientation === 7) {
            imageflip($thumbnail, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($thumbnail, IMG_FLIP_VERTICAL);
        }
    }

    if ($output) {
        if (regexp_match('\.gif$', $original)) {
            $result = imagegif($thumbnail, $output);
        } elseif (regexp_match('\.(jpeg|jpg|jpe)$', $original)) {
            $result = imagejpeg($thumbnail, $output, $quality);
        } elseif (regexp_match('\.png$', $original)) {
            $result = imagepng($thumbnail, $output);
        } else {
            $result = false;
        }
    } else {
        header('Content-type: ' . file_mimetype($original));

        if (regexp_match('\.gif$', $original)) {
            $result = imagegif($thumbnail);
        } elseif (regexp_match('\.(jpeg|jpg|jpe)$', $original)) {
            $result = imagejpeg($thumbnail, null, $quality);
        } elseif (regexp_match('\.png$', $original)) {
            $result = imagepng($thumbnail);
        } else {
            $result = false;
        }
    }
    if ($result === false) {
        return false;
    }

    imagedestroy($thumbnail);

    return true;
}

/**
 * Gets line from file pointer and parse for CSV fields.
 *
 * @param string   $handle
 * @param int|null $length
 * @param string   $delimiter
 * @param string   $escape
 *
 * @return mixed
 */
function file_getcsv($handle, $length = null, $delimiter = ',', $escape = '"')
{
    $delimiter = preg_quote($delimiter);
    $escape    = preg_quote($escape);
    $eof       = false;
    $line      = '';

    while (!$eof) {
        $line .= (empty($length) ? fgets($handle) : fgets($handle, $length));

        $count = preg_match_all('/' . $escape . '/', $line, $dummy);
        if ($count % 2 === 0) {
            $eof = true;
        }
    }

    $csv_line    = preg_replace('/(?:\r\n|[\r\n])?$/', $delimiter, trim($line));
    $csv_pattern = '/(' . $escape . '[^' . $escape . ']*(?:' . $escape . $escape . '[^' . $escape . ']*)*' . $escape . '|[^' . $delimiter . ']*)' . $delimiter . '/';

    if (preg_match_all($csv_pattern, $csv_line, $csv_matches)) {
        $csv_data = $csv_matches[1];
    }

    for ($i = 0; $i < count($csv_data); $i++){
        $csv_data[$i] = preg_replace('/^' . $escape . '(.*)' . $escape . '$/s', '$1', $csv_data[$i]);
        $csv_data[$i] = str_replace($escape . $escape, $escape, $csv_data[$i]);
    }

    return empty($line) ? false : $csv_data;
}
