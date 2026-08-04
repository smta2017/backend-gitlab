<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="2.0"
                xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
                xmlns:outline="http://wkhtmltopdf.org/outline"
                xmlns="http://www.w3.org/1999/xhtml">
    <xsl:output doctype-public="-//W3C//DTD XHTML 1.0 Strict//EN"
                doctype-system="http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd"
                indent="yes" />
    <xsl:template match="outline:outline">
        <html dir="rtl">
            <head>
                <title>Table of Contents</title>
                <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
                <style>
                    @font-face {
                    font-family: frutiger-normal;
                    src:
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/FrutigerLTArabic-55Roman.otf') format('opentype'),
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/FrutigerLTArabic-55Roman.woff2') format('woff2'),
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/FrutigerLTArabic-55Roman.woff') format('woff'),
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/FrutigerLTArabic-55Roman.ttf') format('truetype');
                    font-weight: normal;
                    font-style: normal;
                    }
                    @font-face {
                    font-family: frutiger-bold;
                    src:
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/FrutigerLTArabic-65Bold.otf') format('opentype'),
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/FrutigerLTArabic-65Bold.woff2') format('woff2'),
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/FrutigerLTArabic-65Bold.woff') format('woff'),
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/FrutigerLTArabic-65Bold.ttf') format('truetype');
                    font-weight: bold;
                    font-style: normal;
                    }                    
                    @font-face {
                    font-family: ITC-handel;
                    font-display:fallback;
                    src:
                    url('https://ma-stg.adaa.gov.sa/maapi/report/toc/fonts/ITCHandelGothicArabic-Md.otf') format('opentype'),
                    font-weight:700;
                    font-style: normal;
                    }
                    body {
                    font-family: frutiger-normal, sans-serif;
                    font-size: 24px;
                    font-weight: 400;
                    color: #403F40;
                    padding-top: -5px;
                    padding-right: -3px;
                    }
                    .table-header {
                        font-family: frutiger-bold, sans-serif;
                        font-size: 22px;
                        color: #00665e;
                        font-weight: 700;
                        margin-top: 0;
                        padding-right: 61px;
                        position: relative;
                        padding-top: 6px;
                    }
                    .table-header span
                    {
                        padding-left:20px
                    }
                    .table-header::before {
                        content: '';
                        display: inline-block;
                        background-image: url('https://ma-stg.adaa.gov.sa/maapi/report/images/header-arrow.png');
                        background-repeat: no-repeat;
                        background-size: contain;
                        width: 40px;
                        height: 40px;
                        position: absolute;
                        bottom: -2px;
                        right: 0;
                        padding-right:-1px;
                    }
                    .list-wrapper {
                    position: relative;
                    margin-bottom: 3px;
                    }

                    .list-wrapper:before {
                    content: '.............................................................................................................................................';
                    position: absolute;
                    top: 8px;
                    white-space: nowrap;
                    overflow: hidden;
                    left: 0;
                    right: 0;
                    }
                    span {float: left; display: inline-block; padding-right: 5px; position: relative; top: 5px; background: #fff;}
                    li {
                    background-color: #fff;
                    list-style: none;
                    }
                    .table-list-item {
                    margin-bottom: 5px;
                    }
                    ul {
                    padding-left: 0em;
                    }

                    a {text-decoration:none;} 

                    .table-link {
                    padding-bottom: 5px;
                    position: relative;
                    top: 5px;
                    background-color: #fff;
                    }
                    .table-list {
                    margin-top: 40px;
                    font-size:20px;

                    }
                    .table-list li {
                    font-family: frutiger-bold;
                    color: #000;
                    background: #fff;
                    }
                    .table-list-item:last-child ul:last-child li:last-child {
                    margin-right: -40px;
                    }
                    .table-list .table-inner-list .table-inner-list {
                    display: none;
                    }

                </style>
            </head>
            <body>
                <p class="table-header">جدول المحتويات</p>
                <ul class="table-list"><xsl:apply-templates select="outline:item/outline:item"/></ul>
            </body>
        </html>
    </xsl:template>
    <xsl:template match="outline:item">
        <li class="table-list-item">
            <xsl:if test="@title!=''">
                <div class="list-wrapper">
                    <a class="table-link">
                        <xsl:if test="@link">
                            <xsl:attribute name="href"><xsl:value-of select="@link"/></xsl:attribute>
                        </xsl:if>
                        <xsl:if test="@backLink">
                            <xsl:attribute name="name"><xsl:value-of select="@backLink"/></xsl:attribute>
                        </xsl:if>
                        <xsl:value-of select="@title" />
                    </a>
                    <span> <xsl:value-of select="@page + 1" /> </span>
                </div>
            </xsl:if>
            <ul class="table-inner-list">
                <xsl:comment>added to prevent self-closing tags in QtXmlPatterns</xsl:comment>
                <xsl:apply-templates select="outline:item"/>
            </ul>
        </li>
    </xsl:template>
</xsl:stylesheet>
