const puppeteer = require('puppeteer-core');
const fs = require('fs');
const path = require('path');

async function main() {
  const markdownPath = path.join(__dirname, 'diagrams.md');
  const pdfPath = path.join(__dirname, 'diagrams.pdf');
  const tempHtmlPath = path.join(__dirname, 'temp_diagrams.html');

  console.log('Reading diagrams.md...');
  if (!fs.existsSync(markdownPath)) {
    console.error('Error: diagrams.md not found in the current directory!');
    process.exit(1);
  }

  const markdownContent = fs.readFileSync(markdownPath, 'utf8');

  // Modern HTML Template with Premium Styling & Mermaid/Marked from CDN
  const htmlContent = `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>System Architecture Diagrams - My Indomaret</title>
  
  <!-- Load Marked and Mermaid from CDN -->
  <script src="https://cdn.jsdelivr.net/npm/marked@12.0.0/lib/marked.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/mermaid@10.9.1/dist/mermaid.min.js"></script>
  
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
    
    /* Global Print Settings */
    @page {
      size: A4 portrait;
      margin: 20mm 20mm 25mm 20mm;
    }
    @page :first {
      margin: 0;
    }
    
    * {
      box-sizing: border-box;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      line-height: 1.6;
      color: #1e293b;
      margin: 0;
      padding: 0;
      background-color: #ffffff;
    }
    
    /* Cover Page Styling */
    .cover-page {
      width: 210mm;
      height: 297mm;
      padding: 40mm 25mm;
      background: linear-gradient(135deg, #1e3a8a 0%, #0f172a 100%);
      color: white;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: flex-start;
      break-after: page;
      page-break-after: always;
    }
    
    .cover-logo {
      font-size: 1.4rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.15em;
      color: #38bdf8;
      margin-bottom: 1.5rem;
    }
    
    .cover-page h1 {
      font-size: 3.2rem;
      font-weight: 800;
      line-height: 1.15;
      color: #ffffff;
      margin: 0 0 1.5rem 0;
      border: none;
      padding: 0;
    }
    
    .cover-subtitle {
      font-size: 1.25rem;
      font-weight: 300;
      color: #94a3b8;
      max-width: 600px;
      margin: 0 0 4rem 0;
      line-height: 1.6;
    }
    
    .cover-meta {
      border-top: 1px solid #334155;
      padding-top: 2rem;
      width: 100%;
      max-width: 600px;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.5rem;
    }
    
    .meta-item {
      font-size: 0.9rem;
      color: #cbd5e1;
    }
    
    .meta-item strong {
      color: #ffffff;
      display: block;
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      margin-bottom: 0.25rem;
    }
    
    /* Content Styling */
    .content-wrapper {
      padding: 0;
    }
    
    h2 {
      break-before: page;
      page-break-before: always;
      font-size: 1.8rem;
      font-weight: 700;
      color: #0f172a;
      margin-top: 0;
      margin-bottom: 1.5rem;
      border-bottom: 2px solid #f1f5f9;
      padding-bottom: 0.5rem;
    }
    
    /* Prevent empty page after cover page */
    .content-wrapper > h2:first-of-type {
      break-before: avoid;
      page-break-before: avoid;
    }
    
    p {
      font-size: 1rem;
      color: #334155;
      margin-top: 0;
      margin-bottom: 1.5rem;
    }
    
    strong {
      color: #0f172a;
    }
    
    /* Diagram Container Styling */
    .mermaid {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 24px;
      margin: 24px 0;
      display: flex;
      justify-content: center;
      align-items: center;
      break-inside: avoid;
      page-break-inside: avoid;
      box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.02);
    }
    
    .mermaid svg {
      max-width: 100% !important;
      height: auto !important;
    }
    
    /* Code Elements */
    code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 0.9em;
      background-color: #f1f5f9;
      padding: 0.2em 0.4em;
      border-radius: 4px;
      color: #0f172a;
    }
    
    /* Hide horizontal lines that separate sections in MD */
    hr {
      display: none;
    }
  </style>
</head>
<body>

  <!-- Cover Page -->
  <div class="cover-page">
    <div class="cover-logo">My Indomaret</div>
    <h1>System Architecture Diagrams</h1>
    <p class="cover-subtitle">Dokumentasi teknis alur sistem, basis data, diagram kelas, dan visualisasi proses operasional aplikasi.</p>
    <div class="cover-meta">
      <div class="meta-item">
        <strong>Tanggal Pembuatan</strong>
        <span id="current-date"></span>
      </div>
      <div class="meta-item">
        <strong>Format Output</strong>
        <span>Laporan PDF (A4)</span>
      </div>
    </div>
  </div>

  <!-- Content Container -->
  <div class="content-wrapper">
    <div id="content"></div>
  </div>

  <script>
    // Set date dynamically
    const formatOptions = { year: 'numeric', month: 'long', day: 'numeric' };
    document.getElementById('current-date').textContent = new Date().toLocaleDateString('id-ID', formatOptions);

    // Inject Raw Markdown Content from Node.js
    const markdownText = ${JSON.stringify(markdownContent)};
    
    // Parse Markdown to HTML
    const html = window.marked.parse(markdownText);
    const contentEl = document.getElementById('content');
    contentEl.innerHTML = html;
    
    // Remove the very first main H1 title if present, since we have the cover page
    const firstH1 = contentEl.querySelector('h1');
    if (firstH1) {
      firstH1.remove();
    }
    
    // Find all markdown code blocks with class "language-mermaid"
    // and convert them to <div class="mermaid"> containers for rendering
    document.querySelectorAll('pre code.language-mermaid').forEach(codeEl => {
      const preEl = codeEl.parentElement;
      const mermaidDiv = document.createElement('div');
      mermaidDiv.className = 'mermaid';
      mermaidDiv.textContent = codeEl.textContent;
      preEl.replaceWith(mermaidDiv);
    });
    
    // Initialize Mermaid with clean slate styling
    window.mermaid.initialize({
      startOnLoad: false,
      theme: 'neutral',
      securityLevel: 'loose',
      flowchart: { useMaxWidth: false, htmlLabels: true },
      themeVariables: {
        fontFamily: 'Inter, -apple-system, sans-serif',
        fontSize: '13px',
        nodeBorder: '#cbd5e1',
        mainBkg: '#ffffff',
        nodeTextColor: '#0f172a',
        lineColor: '#64748b',
        actorBorder: '#cbd5e1',
        actorBkg: '#f8fafc',
        actorTextColor: '#0f172a',
        signalColor: '#475569',
        signalLineColor: '#64748b',
        labelBoxBkgColor: '#f8fafc',
        labelBoxBorderColor: '#e2e8f0',
        labelTextColor: '#334155',
        loopLimitBkgColor: '#f1f5f9',
        loopLimitBorderColor: '#cbd5e1'
      }
    });
    
    // Explicitly run rendering
    window.mermaid.run();
  </script>
</body>
</html>`;

  console.log('Writing temporary HTML file...');
  fs.writeFileSync(tempHtmlPath, htmlContent, 'utf8');

  console.log('Launching headless Chrome...');
  // Launching local Chrome executable path on Windows
  const browser = await puppeteer.launch({
    executablePath: 'C:\\\\Program Files\\\\Google\\\\Chrome\\\\Application\\\\chrome.exe',
    headless: true,
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--allow-file-access-from-files']
  });

  try {
    const page = await browser.newPage();
    
    // Navigate to local HTML file URL
    const fileUrl = 'file:///' + tempHtmlPath.replace(/\\\\/g, '/');
    console.log(`Loading URL: \${fileUrl}`);
    await page.goto(fileUrl, { waitUntil: 'networkidle0' });

    console.log('Waiting for Mermaid diagrams to render...');
    // Wait for all mermaid elements to finish rendering
    await page.waitForFunction(() => {
      const elements = document.querySelectorAll('.mermaid');
      if (elements.length === 0) return true;
      return Array.from(elements).every(el => el.getAttribute('data-processed') === 'true');
    }, { timeout: 20000 });

    // Extra brief wait for layout stabilizing
    await page.evaluate(() => new Promise(resolve => setTimeout(resolve, 1000)));

    console.log('Exporting to PDF...');
    await page.pdf({
      path: pdfPath,
      format: 'A4',
      printBackground: true,
      displayHeaderFooter: true,
      headerTemplate: `
        <div style="font-size: 7px; font-family: 'Inter', sans-serif; width: 100%; text-align: right; padding: 5mm 20mm 0 20mm; color: #94a3b8; border-bottom: 1px solid #f1f5f9; box-sizing: border-box;">
          System Architecture Diagrams - My Indomaret
        </div>
      `,
      footerTemplate: `
        <div style="font-size: 7px; font-family: 'Inter', sans-serif; width: 100%; text-align: center; color: #94a3b8; padding: 0 20mm; box-sizing: border-box;">
          Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span>
        </div>
      `,
      margin: {
        top: '20mm',
        bottom: '25mm',
        left: '20mm',
        right: '20mm'
      }
    });

    console.log(`PDF successfully created at: \${pdfPath}`);
  } catch (error) {
    console.error('Error during PDF generation:', error);
  } finally {
    console.log('Closing browser...');
    await browser.close();
    
    console.log('Cleaning up temporary HTML file...');
    if (fs.existsSync(tempHtmlPath)) {
      fs.unlinkSync(tempHtmlPath);
    }
  }
}

main().catch(console.error);
