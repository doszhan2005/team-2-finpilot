package kz.finpilot.app;

import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.Paint;
import android.graphics.Typeface;
import android.graphics.pdf.PdfDocument;
import java.io.IOException;
import java.io.OutputStream;
import java.util.ArrayList;
import java.util.List;

/** Renders the server's monthly report into a paginated PDF using system fonts. */
final class ReportPdf {
    private ReportPdf() {}
    static void write(OutputStream out, Api.Statistics report) throws IOException {
        List<String> rows = new ArrayList<>();
        rows.add("Ай: " + report.date.substring(0,7) + " · " + report.currency);
        rows.add("Кіріс: " + report.income);
        rows.add("Шығыс: " + report.expense);
        rows.add("Таза кіріс: " + report.balance);
        rows.add("Шығыс санаттары");
        if (report.categories != null) for (Api.Share share : report.categories)
            rows.add(share.name + ": " + share.amount + " " + report.currency);
        PdfDocument document = new PdfDocument();
        try {
            int start = 0, page = 1;
            while (start < rows.size()) start = drawPage(document, rows, start, page++);
            document.writeTo(out);
        } finally { document.close(); }
    }
    private static int drawPage(PdfDocument doc, List<String> rows, int start, int number) {
        PdfDocument.Page page = doc.startPage(new PdfDocument.PageInfo.Builder(595,842,number).create());
        Canvas canvas = page.getCanvas();
        Paint p = new Paint(Paint.ANTI_ALIAS_FLAG);
        p.setColor(Color.rgb(8,127,91)); p.setTextSize(25); p.setTypeface(Typeface.DEFAULT_BOLD);
        canvas.drawText("FinPilot · Қаржылық есеп",42,55,p);
        p.setColor(Color.DKGRAY); p.setTypeface(Typeface.DEFAULT); p.setTextSize(12);
        int y = 95;
        while (start < rows.size() && y <= 780) {
            String line = rows.get(start).replace('\n',' ').replace('\r',' ');
            int max = p.breakText(line,true,510,null);
            canvas.drawText(max < line.length() ? line.substring(0,Math.max(0,max-1))+"…" : line,42,y,p);
            start++; y += 24;
        }
        canvas.drawText("FinPilot · " + number,42,813,p);
        doc.finishPage(page);
        return start;
    }
}
