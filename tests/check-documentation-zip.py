"""Check an installable Site Internals archive before distribution."""
from sys import argv
from zipfile import ZipFile

with ZipFile(argv[1]) as archive:
    assert not archive.testzip()
    assert len(archive.namelist()) == len(set(archive.namelist()))
    def read(path):
        return archive.read('site-internals/' + path).decode('utf-8')
    admin = 'src/Admin/'
    dashboard = read(admin + 'class-dashboard.php')
    assert "array( 'documentation', 'about' )" in dashboard
    assert "case 'documentation':" in dashboard and 'DocumentationView::render();' in dashboard
    view = read(admin + 'class-documentationview.php')
    assert 'wpi-doc-' in view and 'data-wpi-documentation' in view
    for part in range(1, 5):
        topic = f'documentation-{part:02}.php'
        assert topic in view and 'return array(' in read(admin + 'Documentation/' + topic)
    assert 'assets/css/documentation.css' in read(admin + 'class-screenassets.php')
    assert read('assets/css/documentation.css').strip()
    assert 'data-wpi-documentation' in read('assets/js/navigation.js')
